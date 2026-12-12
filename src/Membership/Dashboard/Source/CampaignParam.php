<?php

namespace App\Membership\Dashboard\Source;

/**
 * The campaign_id parameter of the campaign dashboard sources
 */
final class CampaignParam
{
    /**
     * @param array<string, mixed> $params
     * @throws \InvalidArgumentException without a valid campaign_id
     */
    public static function id(array $params): int
    {
        $campaignId = filter_var($params['campaign_id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        if ($campaignId === false) {
            throw new \InvalidArgumentException('The campaign_id parameter is required.');
        }
        return $campaignId;
    }
}
