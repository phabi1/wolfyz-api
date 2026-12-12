<?php

namespace App\Membership\Dashboard\Source;

use App\Core\Entity\EntityManager;
use App\Dashboard\Source\SourceInterface;

/**
 * The last requests of a campaign changed, most recent first, with only what
 * the latest requests widget shows. Parameter campaign_id.
 */
class LatestRequests implements SourceInterface
{
    public const LIMIT = 10;

    public function __construct(private readonly EntityManager $entityManager)
    {
    }

    /** @return array{items: list<array{id: int, firstname: string, lastname: string, status: string, updated_at: int|null}>} */
    public function source(array $params = []): array
    {
        $campaignId = CampaignParam::id($params);
        $requests = $this->entityManager->getRepository('wolf-memberships.request')->find(
            ['campaign_id' => ['eq' => $campaignId]],
            [
                'sort' => 'updated_at',
                'order' => 'desc',
                'limit' => self::LIMIT,
                'fields' => ['id', 'firstname', 'lastname', 'status', 'updated_at'],
            ]
        );

        return ['items' => array_map(fn (\stdClass $request) => [
            'id' => (int) $request->id,
            'firstname' => (string) ($request->firstname ?? ''),
            'lastname' => (string) ($request->lastname ?? ''),
            'status' => (string) ($request->status ?? ''),
            'updated_at' => isset($request->updated_at) ? (int) $request->updated_at : null,
        ], $requests)];
    }
}
