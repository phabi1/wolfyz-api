<?php

namespace App\Membership\Dashboard\Source;

use App\Core\Entity\EntityManager;
use App\Dashboard\Source\SourceInterface;
use App\Membership\Entity\Repository\SubscriptionEntityRepositoryInterface;

/**
 * Subscriptions of a campaign by age of the member, at the start of the
 * campaign (season), or today without a start date: the age distribution
 * widget. Parameter campaign_id.
 */
class SubscriptionsByAge implements SourceInterface
{
    public function __construct(private readonly EntityManager $entityManager)
    {
    }

    /** @return array{reference_date: string, ages: object, unknown: int} */
    public function source(array $params = []): array
    {
        $campaignId = CampaignParam::id($params);
        $campaign = $this->entityManager->getRepository('wolf-memberships.campaign')->findById($campaignId);
        if (!$campaign) {
            throw new \InvalidArgumentException('Campaign not found.');
        }
        $repository = $this->entityManager->getRepository('wolf-memberships.subscription');
        if (!$repository instanceof SubscriptionEntityRepositoryInterface) {
            throw new \LogicException('The subscription repository must implement ' . SubscriptionEntityRepositoryInterface::class);
        }

        $referenceDate = !empty($campaign->start_date)
            ? (new \DateTimeImmutable())->setTimestamp((int) $campaign->start_date)
            : new \DateTimeImmutable();
        $result = $repository->countByAge($campaignId, $referenceDate);

        return [
            'reference_date' => $referenceDate->format('Y-m-d'),
            // An object: ages are keys, sent as a JSON object even when they follow each other
            'ages' => (object) $result['ages'],
            'unknown' => (int) $result['unknown'],
        ];
    }
}
