<?php

namespace App\Event\UseCase;

use App\Core\Entity\EntityRepositoryInterface;
use App\Core\Entity\EntityManager;
use App\Core\UseCase\UseCaseInterface;

/**
 * @implements UseCaseInterface<CreateSessionForEventInput, \stdClass>
 */
final class CreateSessionForEventUseCase implements UseCaseInterface {

    private readonly EntityRepositoryInterface $sessionRepository;

    public function __construct(
        EntityManager $entityManager
    ) {
        $this->sessionRepository = $entityManager->getRepository('wolf-events.session');
    }

    public function execute(object $input) {
        $sessionData = $input->data;
        $sessionData['event_id'] = $input->eventId;
        return $this->sessionRepository->insert($sessionData);
    }
}