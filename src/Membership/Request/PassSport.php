<?php

namespace App\Membership\Request;

/**
 * Pass'Sport code of a participant, kept in data.participants[i] of a request:
 * pass_sport_code (entered by the member) and pass_sport_status (set by the staff only).
 * Only a validated code is deducted from the price.
 */
final class PassSport
{
    public const STATUS_PENDING = 'pending';
    public const STATUS_VALIDATED = 'validated';
    public const STATUS_REFUSED = 'refused';

    /**
     * Cleans the Pass'Sport fields of the participants sent by the registration form:
     * the member can never set the status. A code already known for the same participant
     * keeps its status, a new or changed code is pending.
     *
     * @param array<string, mixed> $data Form data sent by the member
     * @param mixed $previousData Data of the stored request, null when it is a new request
     * @return array<string, mixed>
     */
    public static function normalizeData(array $data, mixed $previousData = null): array
    {
        if (!isset($data['participants']) || !is_array($data['participants'])) {
            return $data;
        }

        $previousParticipants = self::toArray(self::toArray($previousData)['participants'] ?? []);

        foreach ($data['participants'] as $index => $participant) {
            if (!is_array($participant)) {
                continue;
            }

            $code = self::normalizeCode($participant['pass_sport_code'] ?? null);
            $previous = self::toArray($previousParticipants[$index] ?? []);
            $previousCode = self::normalizeCode($previous['pass_sport_code'] ?? null);
            $previousStatus = $previous['pass_sport_status'] ?? null;

            $status = null;
            if ($code !== null) {
                $status = $code === $previousCode && is_string($previousStatus) && $previousStatus !== ''
                    ? $previousStatus
                    : self::STATUS_PENDING;
            }

            $participant['pass_sport_code'] = $code;
            $participant['pass_sport_status'] = $status;
            $data['participants'][$index] = $participant;
        }

        return $data;
    }

    public static function normalizeCode(mixed $code): ?string
    {
        if (!is_scalar($code)) {
            return null;
        }

        $code = strtoupper(trim((string) $code));

        return $code === '' ? null : $code;
    }

    /**
     * @return array<mixed>
     */
    private static function toArray(mixed $value): array
    {
        if ($value instanceof \stdClass) {
            return get_object_vars($value);
        }

        return is_array($value) ? $value : [];
    }
}
