<?php

namespace App\Event\UseCase;

use App\Core\UseCase\UseCaseInterface;
use App\Core\Entity\EntityManager;
use App\Event\Entity\Repository\ParticipantRepositoryInterface;

class UpdateParticipantUseCase implements UseCaseInterface
{
    private ParticipantRepositoryInterface $participantRepository;

    public function __construct(
        EntityManager $entityManager,
    ) {
        $participantRepository = $entityManager->getRepository('wolf-events.participant');
        if (!($participantRepository instanceof ParticipantRepositoryInterface)) {
            throw new \Exception("Participant repository must be instance of ParticipantRepositoryInterface");
        }
        $this->participantRepository = $participantRepository;
    }

    public function execute(array $params = [])
    {
        $participant = $this->participantRepository->findById($params['id']);
        if (!$participant) {
            throw new \Exception('Participant not found');
        }

        $data = [];

        if (isset($params['firstname'])) {
            $data['firstname'] = $params['firstname'];
        }
        if (isset($params['lastname'])) {
            $data['lastname'] = $params['lastname'];
        }
        if (isset($params['fields'])) {
            $data['fields'] = $params['fields'];
        }

        $participant = $this->participantRepository->update($params['id'], $data);

        return $participant;
    }
}