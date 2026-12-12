<?php

namespace App\Membership\Dashboard\Source;

use App\Core\Entity\EntityManager;
use App\Dashboard\Source\SourceInterface;

/**
 * The periods of a campaign to pick one to print: the print period widget.
 * Parameter campaign_id.
 */
class GetPeriodsForPrint implements SourceInterface
{
    public function __construct(private readonly EntityManager $entityManager)
    {
    }

    /** @return array{periods: list<array{id: int, title: string}>} */
    public function source(array $params = []): array
    {
        $campaignId = CampaignParam::id($params);
        $periods = $this->entityManager->getRepository('wolf-memberships.period')->find(
            ['campaign_id' => ['eq' => $campaignId]],
            ['fields' => ['id', 'title']]
        );

        return ['periods' => array_map(fn (\stdClass $period) => [
            'id' => (int) $period->id,
            'title' => (string) ($period->title ?? ''),
        ], $periods)];
    }
}
