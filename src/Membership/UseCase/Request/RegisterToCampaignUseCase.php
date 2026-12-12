<?php

namespace App\Membership\UseCase\Request;

use App\Core\Entity\Exception\EntityNotFoundException;
use App\Core\Entity\EntityRepositoryInterface;
use App\Core\UseCase\UseCaseBus;
use App\Core\UseCase\UseCaseInterface;
use App\Core\Entity\EntityManager;
use App\Membership\Request\PassSport;
use App\Membership\Request\RequestMails;
use App\Membership\Request\RequestNotifications;

/**
 * @implements UseCaseInterface<RegisterToCampaignInput, RegisterToCampaignOutput>
 */
final class RegisterToCampaignUseCase implements UseCaseInterface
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

    public function execute(object $input): RegisterToCampaignOutput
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

        $request = $this->requestRepository->insert([
            'status' => 'pending',
            'firstname' => $input->contact['firstname'] ?? null,
            'lastname' => $input->contact['lastname'] ?? null,
            'email' => $input->contact['email'] ?? null,
            'phone' => $input->contact['phone'] ?? null,
            'data' => PassSport::normalizeData($input->data),
            'discount_amount' => $input->discountAmount,
            'token' => bin2hex(random_bytes(16)), // Generate a random token
            'campaign_id' => $campaignId,
        ]);

        $this->requestLogRepository->insert([
            'request_id' => $request->id,
            'status' => 'pending',
            'changed_at' => time(),
        ]);

        if ($this->mails->sendConfirmation($campaign, $request) === false) {
            throw new \Exception('Failed to send confirmation email.');
        }

        if ($this->mails->sendNewRequest($campaign, $request) === false) {
            throw new \Exception('Failed to send new request email.');
        }

        // Bell of the club app
        $this->notifications?->newRequest($campaign, $request);

       

        return new RegisterToCampaignOutput(requestId: (int) $request->id);
    }
}
