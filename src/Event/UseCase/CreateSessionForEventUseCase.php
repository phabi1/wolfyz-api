<?php

namespace App\Event\UseCase;

use App\Core\Entity\EntityManager;
use App\Core\UseCase\UseCaseInterface;

/**
 * @implements UseCaseInterface<CreateSessionForEventInput, \stdClass>
 */
class CreateSessionForEventUseCase implements UseCaseInterface {

    private $sessionRepository;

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