<?php

namespace App\Core\Entity;

/**
 * Checks that the repository EntityManager::getRepository() gave is of the
 * class a use case relies on (a custom repository declared on the entity).
 */
final class Repositories
{
    /**
     * @template T of object
     * @param class-string<T> $class
     * @return T
     */
    public static function expect(EntityRepositoryInterface $repository, string $class): object
    {
        if (!$repository instanceof $class) {
            throw new \LogicException(sprintf('Expected a %s, got a %s.', $class, get_class($repository)));
        }

        return $repository;
    }
}
