<?php

namespace App\Membership\Controller;

use App\Membership\UseCase\NextWheelsOutput;
use App\Membership\UseCase\CurrentWheelsOutput;
use Symfony\Component\HttpFoundation\Request;

use App\Core\Mvc\Controller\EntityController;
use App\Membership\UseCase\CurrentWheelsInput;
use App\Membership\UseCase\Campaign\GetCurrentCampaignInput;
use App\Membership\UseCase\NextWheelsInput;
use App\Membership\UseCase\UpdateCampaignSettingsInput;
use App\Membership\UseCase\WheelProgressInput;
use App\Membership\UseCase\WheelProgressOutput;

class CampaignController extends EntityController
{
    protected $entityName = 'wolf-memberships.campaign';

    /**
     * The campaign running today (between its start and end dates), the home
     * page of the club: {"item": campaign|null}
     *
     * @return array{item: mixed}
     */
    public function currentAction(Request $request): array
    {
        $current = $this->useCaseBus('wolf-memberships.get_current_campaign', new GetCurrentCampaignInput());
        $entity = $current === null ? null : $this->getEntityService()->item($current->id);

        return ['item' => $entity === null ? null : $this->serializeItem($entity)];
    }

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

        /** @var CurrentWheelsOutput $items */
        $items = $this->useCaseBus('wolf-memberships.current_wheels', new CurrentWheelsInput(
            campaignId: (int) $campaignId,
        ));

        return ['items' => $items->items];
    }

    public function wheelProgressAction(Request $request)
    {
        $campaignId = $request->attributes->get('campaign_id');

        /** @var WheelProgressOutput $output */
        $output = $this->useCaseBus('wolf-memberships.wheel_progress', new WheelProgressInput(
            campaignId: (int) $campaignId,
        ));

        return ['items' => $output->items];
    }

    public function nextWheelsAction(Request $request)
    {
        $campaignId = $request->attributes->get('campaign_id');

        if ($campaignId === null) {
            return ['items' => []];
        }

        /** @var NextWheelsOutput $items */
        $items = $this->useCaseBus('wolf-memberships.next_wheels', new NextWheelsInput(
            campaignId: (int) $campaignId,
        ));

        return ['items' => $items->items];
    }
}