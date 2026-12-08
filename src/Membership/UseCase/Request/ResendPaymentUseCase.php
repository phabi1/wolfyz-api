<?php

namespace App\Membership\UseCase\Request;

use App\Core\Entity\Exception\EntityNotFoundException;
use App\Core\Config\Parameters;
use App\Core\Entity\EntityManager;
use App\Core\Entity\EntityRepositoryInterface;
use App\Core\Mail\Mailer;
use App\Core\UseCase\UseCaseInterface;

/**
 * @implements UseCaseInterface<ResendPaymentInput, void>
 */
final class ResendPaymentUseCase implements UseCaseInterface
{
    private readonly EntityRepositoryInterface $campaignEntityRepository;

    private readonly EntityRepositoryInterface $requestEntityRepository;
    private readonly EntityRepositoryInterface $requestLogEntityRepository;
    private readonly ?string $paymentPageUrl;

    public function __construct(EntityManager $entityManager, private readonly Mailer $mailService, Parameters $parameters)
    {
        $this->campaignEntityRepository = $entityManager->getRepository('wolf-memberships.campaign');
        $this->requestEntityRepository = $entityManager->getRepository('wolf-memberships.request');
        $this->requestLogEntityRepository = $entityManager->getRepository('wolf-memberships.request_log');
        $this->paymentPageUrl = $parameters->get('site_membership_request_payment_url') ?: null;
    }

    public function execute(object $input)
    {
        $requestId = $input->requestId;
        if (!$requestId) {
            throw new \InvalidArgumentException('Request ID is required.');
        }
        $request = $this->requestEntityRepository->findById($requestId);
        if (!$request) {
            throw new \RuntimeException('Request not found.');
        }

        if (!$request->email) {
            throw new \RuntimeException('Request does not have an email.');
        }

        $campaign = $this->campaignEntityRepository->findById($request->campaign_id);
        if (!$campaign) {
            throw new EntityNotFoundException('wolf-memberships.campaign', 'Campaign not found.');
        }

        $paymentUrl = $this->buildPaymentUrl($campaign->id, $request);

        try {
            $this->mailService->sendMail(
                $request->email,
                'membership/request-resend-payment',
                [
                    'firstname' => $request->firstname,
                    'lastname' => $request->lastname,
                    'campaignName' => $campaign->title,
                    'request_id' => $requestId,
                    'paymentUrl' => $paymentUrl,
                ]
            );
        } catch (\Exception $e) {
            // Log the error or handle it as needed
            error_log('Failed to send the payment email again: ' . $e->getMessage());
        }

        // Not a status change: the history shows it as its own entry
        $this->requestLogEntityRepository->insert([
            'request_id' => $requestId,
            'status' => 'payment_resent',
            'changed_at' => time(),
            'changed_by' => $input->userId,
        ]);
    }

    private function buildPaymentUrl($campaignId, $request)
    {
        if (!$this->paymentPageUrl) {
            throw new \RuntimeException('Payment page is not configured.');
        }
        return $this->paymentPageUrl . "?campaign_id={$campaignId}&request_id={$request->id}&token={$request->token}";
    }
}