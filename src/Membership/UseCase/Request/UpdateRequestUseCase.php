<?php

namespace App\Membership\UseCase\Request;

use App\Core\Entity\Exception\EntityNotFoundException;
use App\Core\Entity\EntityRepositoryInterface;
use App\Core\UseCase\UseCaseInterface;
use App\Core\Entity\EntityManager;
use App\Membership\Request\PassSport;
use App\Membership\Request\RequestMails;
use App\Membership\Request\RequestNotifications;

/**
 * @implements UseCaseInterface<UpdateRequestInput, UpdateRequestOutput>
 */
final class UpdateRequestUseCase implements UseCaseInterface
{
    private readonly EntityRepositoryInterface $campaignRepository;

    private readonly EntityRepositoryInterface $requestRepository;

    private readonly EntityRepositoryInterface $requestLogRepository;

    public function __construct(
        EntityManager $entityManager,
        private readonly RequestMails $mails,
        private readonly ?RequestNotifications $notifications = null,
    )
    {
        $this->campaignRepository = $entityManager->getRepository('wolf-memberships.campaign');
        $this->requestRepository = $entityManager->getRepository('wolf-memberships.request');
        $this->requestLogRepository = $entityManager->getRepository('wolf-memberships.request_log');
    }

    public function execute(object $input): UpdateRequestOutput
    {
        $campaignId = $input->campaignId;
        if (!$campaignId) {
            throw new \InvalidArgumentException('Campaign ID is required.');
        }

        $campaign = $this->campaignRepository->findById($campaignId);
        if (!$campaign) {
            throw new EntityNotFoundException('wolf-memberships.campaign', 'Campaign not found.');
        }

        if ($campaign->registration_start && $campaign->registration_end) {
            $now = new \DateTime();
            $start = new \DateTime($campaign->registration_start);
            $end = new \DateTime($campaign->registration_end);

            if ($now < $start || $now > $end) {
                throw new \Exception('Registration is not open for this campaign.');
            }
        }

        if (!$input->requestId) {
            throw new \InvalidArgumentException('Request ID is required for updating a request.');
        }

        $request = $this->requestRepository->findById($input->requestId);
        if (!$request) {
            throw new \Exception('Request not found.');
        }

        if ($request->token !== $input->token) {
            throw new \Exception('Invalid token for the request.');
        }

        if ($request->status === 'approved' || $request->status === 'paid') {
            throw new \Exception('Validated requests cannot be updated.');
        }

        $request = $this->requestRepository->update($input->requestId, [
            'status' => 'pending',
            'firstname' => $input->contact['firstname'] ?? null,
            'lastname' => $input->contact['lastname'] ?? null,
            'email' => $input->contact['email'] ?? null,
            'phone' => $input->contact['phone'] ?? null,
            'data' => PassSport::normalizeData($input->data, $request->data ?? null),
            'discount_amount' => $input->discountAmount ?? (int) ($request->discount_amount ?? 0),
            'campaign_id' => $campaignId,
        ]);

        $log = $this->requestLogRepository->insert([
            'request_id' => $request->id,
            'status' => 'pending',
            'changed_at' => time(),
            'changed_by' => null,
        ]);

        if ($this->mails->sendConfirmation($campaign, $request) === false) {
            throw new \Exception('Failed to send confirmation email.');
        }

        if ($this->mails->sendNewRequest($campaign, $request) === false) {
            throw new \Exception('Failed to send new request email.');
        }

        // Bell of the club app
        $this->notifications?->updatedRequest($campaign, $request, isset($log->id) ? (int) $log->id : null);

        return new UpdateRequestOutput(requestId: (int) $request->id);
    }
}
