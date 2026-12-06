<?php

namespace App\Event\UseCase\Registration;

use App\Core\Entity\EntityManager;
use App\Core\UseCase\UseCaseBus;
use App\Core\UseCase\UseCaseInterface;
use App\Membership\UseCase\Campaign\GetCurrentCampaignInput;
use App\Membership\UseCase\Member\ExistsMemberInput;
use App\Membership\UseCase\Member\ExistsMemberOutput;
use App\Membership\UseCase\Subscription\HasSubscriptionInput;

/**
 * @implements UseCaseInterface<CheckSubscriptionInput, CheckSubscriptionOutput>
 */
final class CheckSubscriptionUseCase implements UseCaseInterface
{

    public function __construct(private readonly UseCaseBus $useCaseBus)
    {
    }

    public function execute(object $input)
    {
        /** @var ExistsMemberOutput $res */
        $res = $this->useCaseBus->execute('wolf-memberships.exists_member', new ExistsMemberInput(
            lastname: $input->lastname,
            firstname: $input->firstname,
            birthdate: $input->birthdate,
        ));

        if ($res->exists === false) {
            return new CheckSubscriptionOutput(valid: false, errors: ['member.required']);
        }

        $currentCampaign = $this->useCaseBus->execute('wolf-memberships.get_current_campaign', new GetCurrentCampaignInput());

        if (empty($currentCampaign)) {
            return new CheckSubscriptionOutput(valid: false, errors: ['current_campaign.required']);
        }

        $hasSubscription = $this->useCaseBus->execute('wolf-memberships.has_subscription', new HasSubscriptionInput(
            memberId: $res->id,
            campaignId: (int) $currentCampaign->id,
        ));

        if (empty($hasSubscription)) {
            return new CheckSubscriptionOutput(valid: false, errors: ['subscription.required']);
        }

        return new CheckSubscriptionOutput(valid: true);
        
    }
}