<?php

namespace App\Event\Entity\Service;

use App\Core\Entity\EntityManager;
use App\Core\Entity\EntityService;
use App\Core\UseCase\UseCaseBus;
use App\Event\UseCase\CreateParticipantInput;

class ParticipantEntityService extends EntityService
{
    private UseCaseBus $useCaseBus;


    public function __construct(UseCaseBus $useCaseBus, EntityManager $entityManager)
    {
        parent::__construct($entityManager);
        $this->useCaseBus = $useCaseBus;
        $this->setEntityName('wolf-events.participant');
    }

    public function create($data)
    {
        $participant = $this->useCaseBus->execute('wolf-events.create_participant', new CreateParticipantInput(
            eventId: (int) $data['event_id'],
            ticketId: (int) $data['ticket_id'],
            firstname: (string) $data['firstname'],
            lastname: (string) $data['lastname'],
            fields: $data['fields'] ?? [],
        ));
        return $this->loadById($participant->id);

    }
}