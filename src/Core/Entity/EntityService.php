<?php

namespace App\Core\Entity;

use App\Core\Entity\EntityManager;
use App\Core\Entity\Definition\Definition;
use App\Core\Entity\Definition\Relation;
use App\Core\Db\Query;
use App\Core\Entity\Exception\EntityValidationException;
use App\Core\Entity\Search\SearchInterface;

class EntityService implements EntityServiceInterface
{
    private $entityName;

    private $entityManager;

    private $repository;

    private $aliasMap;

    private SearchInterface $search;

    public function __construct(EntityManager $entityManager)
    {
        $this->aliasMap = new AliasMapper();
        $this->setEntityManager($entityManager);
        $this->setSearch(new \App\Core\Entity\Search\DefaultSearch());
    }

    public function getEntityManager(): EntityManager
    {
        return $this->entityManager;
    }

    public function setEntityManager(EntityManager $entityManager)
    {
        $this->entityManager = $entityManager;
        return $this;
    }

    public function setEntityName($entityName)
    {
        $this->entityName = $entityName;
        return $this;
    }

    public function getSearch()
    {
        return $this->search;
    }

    public function setSearch(SearchInterface $search)
    {
        $this->search = $search;
        $this->search->setEntityService($this);
        return $this;
    }

    public function getRepository(): EntityRepositoryInterface
    {
        if (!$this->repository) {
            if (!$this->entityName) {
                throw new \Exception("Entity name not set for " . get_class($this));
            }
            $this->repository = $this->entityManager->getRepository($this->entityName);
        }
        return $this->repository;
    }

    public function getDefinition()
    {
        return $this->getRepository()->getDefinition(); // Implementation for fetching the entity definition from the repository
    }

    public function getAliasMap()
    {
        return $this->aliasMap;
    }

    public function items($filters = [], $page = 1, $size = 10, $sort = null, array $fields = [], string $search = '')
    {
        $options = [
            'offset' => ($page - 1) * $size,
            'limit' => $size,
        ];

        $joins = [];
        $query = $this->buildConditions($filters, $search, $joins);

        $alias = $this->aliasMap->getAlias($this->entityName);
        if ($sort) {
            foreach ($sort as $sortItem) {
                list($field, $order) = $sortItem;
                if (strpos($field, '.') !== false) {
                    list($relationName, $relationField) = explode('.', $field);
                    if (!$this->getDefinition()->hasRelation($relationName)) {
                        continue; // Skip unknown relations
                    }
                    $relation = $this->getDefinition()->getRelation($relationName);
                    $relationDefinition = $this->entityManager->getRepository($relation['target_entity'])->getDefinition();
                    $relationAlias = $this->aliasMap->getAlias($relation['target_entity']);

                    if (!in_array($relationName, $joins)) {
                        $query->join($relationDefinition->getTable(), $relationAlias, $alias . '.' . $this->getDefinition()->getRelation($relationName)['options']['join_field'] . ' = ' . $relationAlias . '.id');
                        $joins[] = $relationName;
                    }
                    $query->orderBy($relationAlias . '.' . $relationField, $order);
                } else {
                    $query->orderBy($alias . '.' . $field, $order);
                }
            }
        }

        $query->select($alias . '.id');

        $query->range($options['limit'], $options['offset']);
        $db = $this->entityManager->getDb();
        $result = $db->rows($query);

        $ids = array_column($result, 'id');

        return $this->loadByIds($ids, $fields); // Implementation for fetching a list of items based on the definition, provided filters, pagination, and sorting
    }

    public function item($id, array $fields = [])
    {
        $result = $this->loadByIds([$id], $fields);
        return count($result) > 0 ? $result[0] : null;
    }

    public function count($filters = [], string $search = '')
    {
        $db = $this->entityManager->getDb();
        $query = $db->createQuery();
        $definition = $this->getDefinition();

        $alias = $this->aliasMap->getAlias($this->entityName);
        $joins = [];
        $query = $this->buildConditions($filters, $search, $joins);

        $query->select($alias . '.id');

        $rootQuery = $db->createQuery()->from($definition['table'], $alias);
        $rootQuery->where($db->expr()->in($alias . '.id', $query));
        $rootQuery->select('COUNT(*)', 'total');

        return (int) $db->value($rootQuery);
    }

    public function create($data)
    {
        $errors = $this->validateData($data);
        if (count($errors) > 0) {
            throw new EntityValidationException($this->entityName, $errors);
        }
        $entity = $this->getRepository()->insert($data); // Implementation for creating a new item based on the definition and provided data
        return $this->loadById($entity->id); // Fetch the created entity with relations loaded
    }

    public function update($id, $data)
    {
        $entity = $this->getRepository()->findById($id);
        if (!$entity) {
            throw new Exception\EntityNotFoundException($this->entityName);
        }
        $errors = $this->validateData($data, $entity);
        if (count($errors) > 0) {
            throw new EntityValidationException($this->entityName, $errors);
        }
        $this->getRepository()->update($id, $data); // Implementation for updating an existing item by ID based on the definition and provided data
        return $this->loadById($id); // Fetch the updated entity with relations loaded
    }

    public function delete($id)
    {
        return $this->getRepository()->delete($id); // Implementation for deleting an existing item by ID based on the definition
    }

    public function buildSearch(Query $query, string $search, array &$joins)
    {
        if (empty($search)) {
            return;
        }

        $this->getSearch()->build($query, $search, $joins);
    }

    protected function buildConditions(array $filters = [], string $search = '', array &$joins = [])
    {
        $db = $this->entityManager->getDb();
        $query = $db->createQuery();
        $definition = $this->getDefinition();

        $alias = $this->aliasMap->getAlias($this->entityName);
        $query->from($definition->getTable(), $alias);

        if ($filters) {
            foreach ($filters as $field => $condition) {
                $fieldDef = $definition->getFields()->get($field);
                if (!$fieldDef) {
                    continue; // Skip unknown fields
                }

                $this->applyFilterToSql($query, $field, $condition, $alias);
            }
        }

        if ($this->hasRelations($definition)) {
            foreach ($definition->getRelations() as $name => $relation) {
                $relationDefinition = $this->entityManager->getRepository($relation->getTargetEntity())->getDefinition();
                $relationAlias = $this->aliasMap->getAlias($relation->getTargetEntity());

                $match = false;

                foreach ($relationDefinition->getFields() as $fieldName => $fieldDef) {
                    $key = $name . '.' . $fieldName;
                    if (isset($filters[$key])) {
                        $this->applyFilterToSql($query, $fieldName, $filters[$key], $relationAlias);
                        $match = true;
                    }
                }

                if ($match) {
                    $query->join($relationDefinition->getTable(), $relationAlias, $alias . '.' . $relation->getOption('join_field') . ' = ' . $relationAlias . '.id');
                    $joins[] = $name;
                }
            }
        }

        $this->buildSearch($query, $search, $joins);

        return $query;
    }

    protected function applyFilterToSql($query, $field, $condition, $alias = null)
    {
        $db = $this->entityManager->getDb();
        $fieldName = $alias ? $alias . '.' . $field : $field;
        if (\is_array($condition)) {
            foreach ($condition as $operator => $value) {
                switch ($operator) {
                    case 'eq':
                        $query->where($db->expr()->eq($fieldName, $value));
                        break;
                    case 'neq':
                        $query->where($db->expr()->neq($fieldName, $value));
                        break;
                    case 'gt':
                        $query->where($db->expr()->gt($fieldName, $value));
                        break;
                    case 'gte':
                        $query->where($db->expr()->gte($fieldName, $value));
                        break;
                    case 'lt':
                        $query->where($db->expr()->lt($fieldName, $value));
                        break;
                    case 'lte':
                        $query->where($db->expr()->lte($fieldName, $value));
                        break;
                    case 'in':
                        if (is_array($value) && !empty($value)) {
                            $query->where($db->expr()->in($fieldName, $value));
                        }
                        break;
                    case 'nin':
                        if (is_array($value) && !empty($value)) {
                            $query->where($db->expr()->nin($fieldName, $value));
                        }
                        break;
                    case 'like':
                        $query->where($db->expr()->like($fieldName, '%' . $value . '%'));
                        break;
                    case 'nlike':
                        $query->where($db->expr()->nlike($fieldName, '%' . $value . '%'));
                        break;
                }
            }
        } else {
            // Default to equality if condition is not an array
            $query->where($db->expr()->eq($fieldName, $condition));
        }
    }

    protected function validateData(array &$data, $entity = null): array
    {
        $errors = [];

        $readonlyFields = $this->getDefinition()->getFields()->getReadonyFields();
        foreach ($readonlyFields as $field) {
            $fieldName = $field->getName();
            if (\array_key_exists($fieldName, $data)) {
                $this->addError($fieldName, 'readonly', 'Field is readonly', $errors);
            }
        }

        if (!$entity) {
            $requiredFields = $this->getDefinition()->getFields()->getRequiredFields();
            foreach ($requiredFields as $field) {
                $fieldName = $field->getName();
                if (\array_key_exists($fieldName, $data) === false) {
                    $this->addError($fieldName, 'required', 'Field is required', $errors);
                }
            }
        }

        return $errors;
    }

    protected function addError(string $field, string $error, string $message, array &$errors)
    {
        if (\array_key_exists($field, $errors) === false) {
            $errors[$field][$error] = $message;
        }
    }

    protected function loadById($id, array $fields = [])
    {
        $result = $this->loadByIds([$id], $fields);
        return count($result) > 0 ? $result[0] : null;
    }

    /**
     * Load entities by ids with optional fields and relations.
     * @param mixed $ids
     * @param array $fields
     * @return array
     */
    protected function loadByIds($ids, array $fields = [])
    {
        if (empty($ids)) {
            return [];
        }

        $byPassFields = empty($fields);

        $db = $this->entityManager->getDb();
        $query = $db->createQuery();
        $definition = $this->getDefinition();
        $alias = $this->aliasMap->getAlias($this->entityName);
        $query->from($definition->getTable(), $alias);

        foreach ($definition->getFields() as $fieldDef) {
            if (!$byPassFields && !in_array($fieldDef->getName(), $fields)) {
                continue; // Skip fields not in the requested list
            }
            $query->select($alias . '.' . $fieldDef->getName());
        }

        $query->where($db->expr()->in($alias . '.id', $ids));

        $relationFields = [];

        if ($definition->hasRelations()) {
            foreach ($definition->getRelations() as $relation) {

                $relationName = $relation->getName();
                $bypassRelationFields = $byPassFields;
                $_relationFields = [];
                if (!$byPassFields) {

                    if (in_array($relationName, $fields)) {
                        $bypassRelationFields = true;
                    }

                    if (!$bypassRelationFields) {
                        $_relationFields = array_filter($fields, function ($field) use ($relationName) {
                            return strpos($field, $relationName . '.') === 0;
                        });
                    }
                }


                if (empty($_relationFields) && !$bypassRelationFields) {
                    continue;
                }

                $relationFields[] = $relationName;
                $relationDefinition = $this->entityManager->getRepository($relation->getTargetEntity())->getDefinition();
                $relationAlias = $this->aliasMap->getAlias($relation->getTargetEntity());

                if ($relation->getType() === Relation::TYPE_ONE_TO_ONE) {
                    // The id of the related entity is the join field itself:
                    // read without a join nor GROUP_CONCAT, which gave the
                    // first wheel to every wheel assignment on the production
                    // database server
                    $query->select($alias . '.' . $relation->getOption('join_field'), $relationName . '_ids');
                } else if ($relation->getType() === Relation::TYPE_ONE_TO_MANY) {
                    $query->leftJoin($relationDefinition->getTable(), $relationAlias, $relationAlias . '.' . $relation->getOption('join_field') . ' = ' . $alias . '.id');
                    $query->select('GROUP_CONCAT(' . $relationAlias . '.id) as ' . $relationName . '_ids');
                }
            }
        }
        $query->groupBy($alias . '.id');

        $result = $db->rows($query);
        $items = array_reduce($result, function ($carry, $item) {
            $carry[$item->id] = $item;
            return $carry;
        }, []);

        $rows = [];
        foreach ($ids as $id) {
            $line = $items[$id] ?? null;
            if (!$line) {
                continue; // Skip if the item is not found
            }
            $row = $this->getRepository()->unserialize($line);
            foreach ($relationFields as $relationField) {
                $row->{$relationField . '_ids'} = $line->{$relationField . '_ids'};
            }
            $rows[] = $row;

        }

        $this->loadRelations($rows, $definition, $fields);

        return $rows; // Implementation for fetching a list of items by their IDs based on the definition
    }

    private function hasRelations($definition)
    {
        return $definition->hasRelations();
    }

    private function loadRelations(&$items, Definition $definition, &$fields)
    {
        if (!$definition->hasRelations()) {
            return;
        }

        $bypassFields = count($fields) === 0;

        foreach ($definition->getRelations() as $relation) {

            $relationName = $relation->getName();

            $bypassRelationFields = $bypassFields;
            $relationFields = [];
            if (!$bypassFields) {

                if (in_array($relationName, $fields)) {
                    $bypassRelationFields = true;
                }

                if (!$bypassRelationFields) {
                    foreach ($fields as $field) {
                        if (strpos($field, $relationName . '.') === 0) {
                            $relationFields[] = substr($field, strlen($relationName) + 1);
                        }
                    }
                }
            }

            if (empty($relationFields) && !$bypassRelationFields) {
                continue;
            }

            $ids = [];
            $prop = $relationName . '_ids';

            $relationType = $relation->getType();

            foreach ($items as $item) {
                if (!empty($item->$prop)) {
                    array_push($ids, ...explode(',', (string) $item->$prop));
                }
            }

            $ids = array_unique($ids);

            if (!empty($ids)) {
                $repository = $this->entityManager->getRepository($relation->getTargetEntity());
                if (!empty($relationFields)) {
                    // Only the visible fields of the related entity, as the
                    // names come from the request and go into the query, and
                    // always its id, which the related items are matched on
                    $targetFields = $repository->getDefinition()->getFields();
                    $relationFields = array_values(array_unique(array_merge(['id'], array_filter(
                        $relationFields,
                        fn ($field) => $targetFields->has($field) && !$targetFields->get($field)->isHidden()
                    ))));
                }
                $relatedItems = $repository->findByIds($ids, ['fields' => $relationFields]);

                $relatedItemsById = [];
                foreach ($relatedItems as $relatedItem) {
                    $relatedItemsById[$relatedItem->id] = $relatedItem;
                }
            } else {
                $relatedItemsById = [];
            }

            foreach ($items as $item) {
                if (!empty($item->$prop)) {
                    $relatedIds = array_unique(explode(',', (string) $item->$prop));
                } else {
                    $relatedIds = [];
                }
                if ($relationType === Relation::TYPE_ONE_TO_ONE) {
                    $relatedId = $relatedIds[0] ?? null;
                    $relationEntity = isset($relatedItemsById[$relatedId]) ? $relatedItemsById[$relatedId] : null;
                    $item->$relationName = $relationEntity;
                } else if ($relationType === Relation::TYPE_ONE_TO_MANY) {
                    $item->{$relationName} = array_values(array_map(function ($relatedId) use ($relatedItemsById) {
                        $relationEntity = isset($relatedItemsById[$relatedId]) ? $relatedItemsById[$relatedId] : null;
                        return $relationEntity;
                    }, $relatedIds));
                }
            }
        }
    }
}