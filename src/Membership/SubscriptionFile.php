<?php

namespace App\Membership;

use App\File\Presign\PresignedUrlService;

/**
 * Files of the subscriptions (and membership requests) on the files service:
 * "<campaign id>/<type>/<random>-<file name>", e.g.
 * "12/medical_certificate/3f9c0a6b1d2e-certificat.pdf".
 */
final class SubscriptionFile
{
    /** Types: the file columns of the subscriptions */
    public const TYPES = ['medical_certificate', 'identity_photo', 'medical_form'];

    /** Names used by the membership requests (website form) */
    private const ALIASES = ['health_questionnaire' => 'medical_form'];

    /**
     * @return string|null the type, null when unknown
     */
    public static function normalizeType(?string $type): ?string
    {
        if ($type === null) {
            return null;
        }
        $type = self::ALIASES[$type] ?? $type;

        return in_array($type, self::TYPES, true) ? $type : null;
    }

    public static function key(PresignedUrlService $files, int $campaignId, string $type, string $filename): string
    {
        $type = self::normalizeType($type) ?? throw new \InvalidArgumentException(sprintf(
            'Unknown subscription file type "%s" (%s)',
            $type,
            implode(', ', self::TYPES),
        ));

        return $files->newPrefixedKey($campaignId . '/' . $type, $filename);
    }
}
