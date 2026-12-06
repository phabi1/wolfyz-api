<?php

namespace App\Membership\UseCase\Request;

use App\Core\Config\Parameters;
use App\Core\Entity\EntityRepositoryInterface;
use App\Core\Events\EventDispatcher;
use App\Core\UseCase\UseCaseInterface;
use App\Core\Entity\EntityManager;
use App\Core\Mail\Mailer;
use App\Membership\Event\RequestStatusChangedEvent;

/**
 * @implements UseCaseInterface<MarkAsRejectedRequestInput, void>
 */
final class MarkAsRejectedRequestUseCase implements UseCaseInterface
{
    private readonly EntityRepositoryInterface $campaignRepository;
    private readonly EntityRepositoryInterface $requestRepository;

    private readonly EntityRepositoryInterface $requestLogRepository;

    private readonly ?string $editUrl;

    public function __construct(
        EntityManager $entityManager,
        private readonly Mailer $mailService,
        Parameters $parameters,
        private readonly EventDispatcher $eventDispatcher
    ) {
        $this->campaignRepository = $entityManager->getRepository('wolf-memberships.campaign');
        $this->requestRepository = $entityManager->getRepository('wolf-memberships.request');
        $this->requestLogRepository = $entityManager->getRepository('wolf-memberships.request_log');
        $this->editUrl = $parameters->get('site_membership_request_edit_url');
    }

    public function execute(object $input): void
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

        if ($request->status !== 'pending') {
            throw new \Exception('Only pending requests can be rejected.');
        }

        $campaign = $this->campaignRepository->findById($campaignId);

        // Update the request status to 'rejected'
        $updatedRequest = $this->requestRepository->update($requestId, [
            'status' => 'rejected',
        ]);

        $this->requestLogRepository->insert([
            'request_id' => $requestId,
            'status' => 'rejected',
            'params' => [
                'reason' => $input->reason,
            ],
            'changed_at' => time(),
            'changed_by' => $input->userId,
        ]);

        $editUrl = $this->buildEditUrl($campaign, $request);

        // Send an email notification to the user
        try {
            $this->mailService->sendMail(
                $updatedRequest->email,
                'membership/request-rejected',
                [
                    'firstname' => $updatedRequest->firstname,
                    'lastname' => $updatedRequest->lastname,
                    'campaignName' => $campaign->title,
                    'reason' => $input->reason,
                    'editUrl' => $editUrl,
                ]
            );
        } catch (\Exception $e) {
            // Log the error or handle it as needed
            error_log('Failed to send rejection email: ' . $e->getMessage());
        }

        $this->eventDispatcher->dispatch(
            RequestStatusChangedEvent::EVENT,
            new RequestStatusChangedEvent($updatedRequest, 'rejected')
        );
    }

    private function buildEditUrl($campaign, $request): string
    {
        return $this->editUrl . "?campaign_id={$campaign->id}&request_id={$request->id}&token={$request->token}";
    }
}