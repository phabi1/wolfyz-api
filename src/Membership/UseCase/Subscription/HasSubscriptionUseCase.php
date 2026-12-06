<?php

namespace App\Membership\UseCase\Subscription;

use App\Core\Entity\EntityRepositoryInterface;
use App\Core\Entity\EntityManager;
use App\Core\UseCase\UseCaseInterface;

/**
 * @implements UseCaseInterface<HasSubscriptionInput, bool>
 */
final class HasSubscriptionUseCase implements UseCaseInterface
{
    private readonly EntityRepositoryInterface $subscriptionRepository;

    public function __construct(EntityManager $entityManager)
    {
        $this->subscriptionRepository = $entityManager->getRepository('wolf-memberships.subscription');
    }

    public function execute(object $input)
    {
        $memberId = $input->memberId;
        $campaignId = $input->campaignId;

        if (empty($memberId) || empty($campaignId)) {
            return false;
        }

        $subscription = $this->subscriptionRepository->exists([
            'member_id' => ['eq' => $memberId],
            'campaign_id' => ['eq' => $campaignId]
        ]);

        return $subscription;
    }
}