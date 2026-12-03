<?php

namespace App\Event\Model;

use App\Core\Entity\Exception\EntityValidationException;

/**
 * Type of an event (event.event_type), chosen in the club app.
 */
class EventType
{
    /** Stage. */
    const CAMP = 'camp';
    const COMPETITION = 'competition';
    const GENERAL_ASSEMBLY = 'general_assembly';
    const OTHER = 'other';

    const ALL = [self::CAMP, self::COMPETITION, self::GENERAL_ASSEMBLY, self::OTHER];

    /**
     * Checks the type sent to save an event: none is "other".
     *
     * @throws EntityValidationException
     */
    public static function normalize($type): string
    {
        if ($type === null || $type === '') {
            return self::OTHER;
        }
        if (!is_string($type) || !in_array($type, self::ALL, true)) {
            throw new EntityValidationException('wolf-events.event', ['event_type' => 'Unknown event type']);
        }
        return $type;
    }
}
