<?php

namespace App\Membership\Dashboard\Source;

use App\Core\Entity\EntityManager;
use App\Dashboard\Source\SourceInterface;
use App\Membership\Entity\Repository\SubscriptionEntityRepositoryInterface;

/**
 * Subscriptions of a campaign by gender of the member (male, female, other):
 * the gender distribution widget. Parameter campaign_id.
 */
class SubscriptionsByGender implements SourceInterface
{
    public function __construct(private readonly EntityManager $entityManager)
    {
    }

    /** @return array{counts: array<string, int>} */
    public function source(array $params = []): array
    {
        $campaignId = CampaignParam::id($params);
        $repository = $this->entityManager->getRepository('wolf-memberships.subscription');
        if (!$repository instanceof SubscriptionEntityRepositoryInterface) {
            throw new \LogicException('The subscription repository must implement ' . SubscriptionEntityRepositoryInterface::class);
        }

        return ['counts' => $repository->countByGender($campaignId)];
    }
}
