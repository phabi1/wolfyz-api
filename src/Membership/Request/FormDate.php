<?php

namespace App\Membership\Request;

/**
 * Dates entered in the registration form ("YYYY-MM-DD") to the timestamps
 * that date fields of the entities expect.
 */
final class FormDate
{
    public static function toTimestamp(mixed $value): ?int
    {
        if (!is_string($value) || $value === '') {
            return null;
        }

        $date = \DateTimeImmutable::createFromFormat('!Y-m-d', $value);
        if ($date === false || $date->format('Y-m-d') !== $value) {
            return null;
        }

        // Same convention as EntityRepository::unserialize() for date fields: local midnight.
        return mktime(0, 0, 0, (int) $date->format('n'), (int) $date->format('j'), (int) $date->format('Y')) ?: null;
    }
}
