<?php

namespace App\Event\Entity\Service;

use App\Core\Entity\EntityManager;
use App\Core\Entity\EntityService;
use App\Core\UseCase\UseCaseBus;
use App\Event\UseCase\CreateEventInput;
use App\Event\UseCase\UpdateEventInput;

class EventEntityService extends EntityService
{
    private UseCaseBus $useCaseBus;


    public function __construct(UseCaseBus $useCaseBus, EntityManager $entityManager)
    {
        parent::__construct($entityManager);
        $this->useCaseBus = $useCaseBus;
        $this->setEntityName('wolf-events.event');
    }

    public function create($data)
    {
        $event = $this->useCaseBus->execute('wolf-events.create_event', new CreateEventInput(
            title: isset($data['title']) ? (string) $data['title'] : 'Untitled Event',
            eventType: $data['event_type'] ?? null,
            slug: isset($data['slug']) ? (string) $data['slug'] : null,
            eventStart: $data['event_start'] ?? null,
            eventEnd: $data['event_end'] ?? null,
            registrationStart: $data['registration_start'] ?? null,
            registrationEnd: $data['registration_end'] ?? null,
            participantMax: isset($data['participant_max']) ? (int) $data['participant_max'] : null,
            paymentMethods: $data['payment_methods'] ?? null,
            participantFields: $data['participant_fields'] ?? [],
            sessions: $data['sessions'] ?? [],
            tickets: $data['tickets'] ?? [],
        ));
        return $this->loadById($event->id);

    }

    public function update($id, $data)
    {
        $changes = $data;
        unset($changes['id'], $changes['sessions'], $changes['tickets']);
        $this->useCaseBus->execute('wolf-events.update_event', new UpdateEventInput(
            id: (int) $id,
            changes: $changes,
            sessions: $data['sessions'] ?? [],
            tickets: $data['tickets'] ?? [],
        ));
        return $this->loadById($id);
    }
}