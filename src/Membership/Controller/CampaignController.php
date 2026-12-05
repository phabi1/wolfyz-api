<?php

namespace App\Membership\Controller;

use Symfony\Component\HttpFoundation\Request;

use App\Core\Mvc\Controller\EntityController;
use App\Membership\UseCase\CurrentWheelsInput;
use App\Membership\UseCase\NextWheelsInput;
use App\Membership\UseCase\UpdateCampaignSettingsInput;

class CampaignController extends EntityController
{
    protected $entityName = 'wolf-memberships.campaign';

    public function updateCampaignSettingsAction(Request $request)
    {
        $campaignId = $request->attributes->get('campaign_id');
        $settings = $request->getPayload()->all();

        $this->useCaseBus('wolf-memberships.update_campaign_settings', new UpdateCampaignSettingsInput(
            campaignId: (int) $campaignId,
            settings: $settings,
        ));

        return ['success' => true];
    }

    public function currentWheelsAction(Request $request)
    {
        $campaignId = $request->attributes->get('campaign_id');

        if ($campaignId === null) {
            return ['items' => []];
        }

        $items = $this->useCaseBus('wolf-memberships.current_wheels', new CurrentWheelsInput(
            campaignId: (int) $campaignId,
        ));

        return ['items' => $items];
    }

    public function nextWheelsAction(Request $request)
    {
        $campaignId = $request->attributes->get('campaign_id');

        if ($campaignId === null) {
            return ['items' => []];
        }

        $items = $this->useCaseBus('wolf-memberships.next_wheels', new NextWheelsInput(
            campaignId: (int) $campaignId,
        ));

        return ['items' => $items];
    }
}