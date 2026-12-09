<?php

namespace App\Membership\Dashboard\Source;

use App\Core\Entity\EntityManager;
use App\Dashboard\Source\SourceInterface;

/**
 * Number of entities of a campaign (requests, subscriptions, lessons,
 * periods...): the totals of the campaign dashboard. Parameter campaign_id,
 * and the filterable fields of the entity (e.g. status of the requests):
 * equality, other parameters ignored.
 */
class CampaignCount implements SourceInterface
{
    /**
     * @param string[] $filters fields of the entity the count can be filtered on
     */
    public function __construct(
        private readonly EntityManager $entityManager,
        private readonly string $entity,
        private readonly array $filters = [],
    ) {
    }

    /** @return array{value: int} */
    public function source(array $params = []): array
    {
        $campaignId = filter_var($params['campaign_id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        if ($campaignId === false) {
            throw new \InvalidArgumentException('The campaign_id parameter is required.');
        }

        $filters = ['campaign_id' => ['eq' => $campaignId]];
        foreach ($this->filters as $field) {
            $value = $params[$field] ?? null;
            if (is_string($value) && $value !== '') {
                $filters[$field] = ['eq' => $value];
            }
        }

        return ['value' => $this->entityManager->getRepository($this->entity)->count($filters)];
    }
}
