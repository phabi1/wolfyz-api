<?php

namespace App\Event\UseCase\Registration;

use App\Core\Entity\EntityManager;
use App\Core\UseCase\UseCaseBus;
use App\Core\UseCase\UseCaseInterface;
use App\Membership\UseCase\Campaign\GetCurrentCampaignInput;
use App\Membership\UseCase\Member\ExistsMemberInput;
use App\Membership\UseCase\Subscription\HasSubscriptionInput;

/**
 * @implements UseCaseInterface<CheckSubscriptionInput, array{valid: bool, errors: list<string>}>
 */
class CheckSubscriptionUseCase implements UseCaseInterface
{
    private $useCaseBus;


    public function __construct(UseCaseBus $useCaseBus)
    {
        $this->useCaseBus = $useCaseBus;
    }

    public function execute(object $input)
    {
        $res = $this->useCaseBus->execute('wolf-memberships.exists_member', new ExistsMemberInput(
            lastname: $input->lastname,
            firstname: $input->firstname,
            birthdate: $input->birthdate,
        ));

        if ($res['exists'] === false) {
            return [
                'valid' => false,
                'errors' => ['member.required']
            ];
        }

        $currentCampaign = $this->useCaseBus->execute('wolf-memberships.get_current_campaign', new GetCurrentCampaignInput());

        if (empty($currentCampaign)) {
            return [
                'valid' => false,
                'errors' => ['current_campaign.required']
            ];
        }

        $hasSubscription = $this->useCaseBus->execute('wolf-memberships.has_subscription', new HasSubscriptionInput(
            memberId: $res['id'],
            campaignId: (int) $currentCampaign->id,
        ));

        if (empty($hasSubscription)) {
            return [
                'valid' => false,
                'errors' => ['subscription.required']
            ];
        }

        return [
            'valid' => true,
            'errors' => []
        ];
        
    }
}