<?php

namespace App\Event\Controller;

use App\Core\Mvc\Controller\EntityController;
use App\Event\UseCase\CopyEventInput;
use App\Event\UseCase\GetAmountForEventInput;
use App\Event\UseCase\PrintParticipantsInput;
use Symfony\Component\HttpFoundation\Request;

class EventController extends EntityController
{
    protected $entityName = 'wolf-events.event';

    public function copyAction(Request $request)
    {
        $eventId = (int) $this->getIdentifierValue($request);
        $payload = $request->getPayload()->all();
        $title = isset($payload['title']) ? trim((string) $payload['title']) : '';

        $newEvent = $this->useCaseBus('wolf-events.copy_event', new CopyEventInput(
            eventId: $eventId,
            title: $title,
        ));
        return ['id' => $newEvent->id];
    }

    public function printParticipantsAction($request)
    {
        $id = $this->getIdentifierValue($request);
        return $this->serialize($this->useCaseBus('wolf-events.print_participants', new PrintParticipantsInput(eventId: (int) $id)));
    }

    public function amountAction ($request)
    {
        $eventId = $this->getIdentifierValue($request);
        $useCaseBus = $this->getService('use-case-bus');
        $amount = $useCaseBus->execute('wolf-events.get_amount_for_event', new GetAmountForEventInput(eventId: (int) $eventId));
        return ['amount' => $amount];
    }
}