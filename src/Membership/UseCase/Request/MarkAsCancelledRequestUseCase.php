<?php

namespace App\Membership\UseCase\Request;

use App\Core\Entity\EntityRepositoryInterface;
use App\Core\Events\EventDispatcher;
use App\Core\UseCase\UseCaseInterface;
use App\Core\Entity\EntityManager;
use App\Membership\Event\RequestStatusChangedEvent;
use App\Membership\Request\RequestMails;

/**
 * @implements UseCaseInterface<MarkAsCancelledRequestInput, array{}>
 */
class MarkAsCancelledRequestUseCase implements UseCaseInterface
{
    private $requestRepository;

    private EntityRepositoryInterface $campaignRepository;

    private EntityRepositoryInterface $requestLogRepository;

    private RequestMails $mails;
    private $eventDispatcher;

    public function __construct(
        EntityManager $entityManager,
        RequestMails $mails,
        EventDispatcher $eventDispatcher
    ) {
        $this->requestRepository = $entityManager->getRepository('wolf-memberships.request');
        $this->campaignRepository = $entityManager->getRepository('wolf-memberships.campaign');
        $this->requestLogRepository = $entityManager->getRepository('wolf-memberships.request_log');
        $this->mails = $mails;
        $this->eventDispatcher = $eventDispatcher;
    }

    public function execute(object $input): array
    {
        $campaignId = $input->campaignId;
        if (!$campaignId) {
            throw new \InvalidArgumentException('Campaign ID is required.');
        }

        $requestId = $input->requestId;
        if (!$requestId) {
            throw new \InvalidArgumentException('Request ID is required.');
        }

        // Fetch the request from the repository
        $request = $this->requestRepository->findById($requestId);
        if (!$request) {
            throw new \Exception('Request not found.');
        }

        if ($request->status == 'paid') {
            throw new \Exception('Paid requests cannot be cancelled.');
        }

        // Update the request status to 'cancelled'
        $updatedRequest = $this->requestRepository->update($requestId, [
            'status' => 'cancelled',
        ]);

        $this->requestLogRepository->insert([
            'request_id' => $requestId,
            'status' => 'cancelled',
            'changed_at' => time(),
            'changed_by' => $input->userId,
        ]);

        // The cancellation is done even when the email cannot be sent
        try {
            $this->mails->sendCancellation($this->campaignRepository->findById($campaignId), $updatedRequest);
        } catch (\Exception $e) {
            error_log('Failed to send cancellation email: ' . $e->getMessage());
        }

        $this->eventDispatcher->dispatch(
            RequestStatusChangedEvent::EVENT,
            new RequestStatusChangedEvent($updatedRequest, 'cancelled')
        );

        return [];
    }
}