<?php

namespace App\Membership\UseCase\Request;

use App\Core\Entity\EntityRepositoryInterface;
use App\Core\UseCase\UseCaseInterface;
use App\Core\Entity\EntityManager;
use App\Membership\Request\RequestMails;

class UpdateRequestUseCase implements UseCaseInterface
{
    private EntityRepositoryInterface $campaignRepository;

    private EntityRepositoryInterface $requestRepository;

    private EntityRepositoryInterface $requestLogRepository;

    private RequestMails $mails;

    public function __construct(EntityManager $entityManager, RequestMails $mails)
    {
        $this->campaignRepository = $entityManager->getRepository('wolf-memberships.campaign');
        $this->requestRepository = $entityManager->getRepository('wolf-memberships.request');
        $this->requestLogRepository = $entityManager->getRepository('wolf-memberships.request_log');
        $this->mails = $mails;
    }

    public function execute(array $params = []): array
    {
        $campaignId = $params['campaign_id'] ?? null;
        if (!$campaignId) {
            throw new \InvalidArgumentException('Campaign ID is required.');
        }

        $campaign = $this->campaignRepository->findById($campaignId);
        if (!$campaign) {
            throw new \Exception('Campaign not found.');
        }

        if ($campaign->registration_start && $campaign->registration_end) {
            $now = new \DateTime();
            $start = new \DateTime($campaign->registration_start);
            $end = new \DateTime($campaign->registration_end);

            if ($now < $start || $now > $end) {
                throw new \Exception('Registration is not open for this campaign.');
            }
        }

        if (!isset($params['request_id'])) {
            throw new \InvalidArgumentException('Request ID is required for updating a request.');
        }

        $request = $this->requestRepository->findById($params['request_id']);
        if (!$request) {
            throw new \Exception('Request not found.');
        }

        if ($request->token !== $params['token']) {
            throw new \Exception('Invalid token for the request.');
        }

        if ($request->status === 'approved' || $request->status === 'paid') {
            throw new \Exception('Validated requests cannot be updated.');
        }

        $request = $this->requestRepository->update($params['request_id'], [
            'status' => 'pending',
            'firstname' => $params['contact']['firstname'] ?? null,
            'lastname' => $params['contact']['lastname'] ?? null,
            'email' => $params['contact']['email'] ?? null,
            'phone' => $params['contact']['phone'] ?? null,
            'data' => $params['data'] ?? [],
            'discount_amount' => (int) ($params['discount_amount'] ?? ($request->discount_amount ?? 0)),
            'campaign_id' => $campaignId,
        ]);

        $this->requestLogRepository->insert([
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

        return [
            'request_id' => $request->id,
        ];
    }
}
