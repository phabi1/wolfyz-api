<?php

namespace App\Event\UseCase;

use App\Core\UseCase\UseCaseInterface;
use App\Core\Entity\EntityManager;
use App\Event\Entity\Repository\ParticipantRepositoryInterface;

/**
 * @implements UseCaseInterface<UpdateParticipantInput, \stdClass>
 */
final class UpdateParticipantUseCase implements UseCaseInterface
{
    private readonly ParticipantRepositoryInterface $participantRepository;

    public function __construct(
        EntityManager $entityManager,
    ) {
        $participantRepository = $entityManager->getRepository('wolf-events.participant');
        if (!($participantRepository instanceof ParticipantRepositoryInterface)) {
            throw new \Exception("Participant repository must be instance of ParticipantRepositoryInterface");
        }
        $this->participantRepository = $participantRepository;
    }

    public function execute(object $input)
    {
        $participant = $this->participantRepository->findById($input->id);
        if (!$participant) {
            throw new \Exception('Participant not found');
        }

        $data = [];

        if ($input->firstname !== null) {
            $data['firstname'] = $input->firstname;
        }
        if ($input->lastname !== null) {
            $data['lastname'] = $input->lastname;
        }
        if ($input->fields !== null) {
            $data['fields'] = $input->fields;
        }

        $participant = $this->participantRepository->update($input->id, $data);

        return $participant;
    }
}