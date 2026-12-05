<?php

namespace App\Membership\UseCase;

final class UpdateCampaignSettingsInput
{
    /**
     * @param array<string, mixed> $settings
     */
    public function __construct(
        public readonly int $campaignId,
        public readonly array $settings,
    ) {
    }
}
