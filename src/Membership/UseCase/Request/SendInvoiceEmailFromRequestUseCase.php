<?php

namespace App\Membership\UseCase\Request;

use App\Core\Entity\Exception\EntityNotFoundException;
use App\Core\Entity\EntityManager;
use App\Core\Entity\EntityRepositoryInterface;
use App\Core\Mail\Mailer;
use App\Core\UseCase\UseCaseInterface;
use App\Membership\Request\Invoice;

/**
 * @implements UseCaseInterface<SendInvoiceEmailFromRequestInput, SendInvoiceEmailFromRequestOutput>
 */
final class SendInvoiceEmailFromRequestUseCase implements UseCaseInterface
{
    private readonly EntityRepositoryInterface $campaignRepository;

    private readonly EntityRepositoryInterface $requestRepository;

    public function __construct(EntityManager $entityManager, private readonly Mailer $mailService, private readonly Invoice $invoice)
    {
        $this->campaignRepository = $entityManager->getRepository('wolf-memberships.campaign');
        $this->requestRepository = $entityManager->getRepository('wolf-memberships.request');
    }

    public function execute(object $input): SendInvoiceEmailFromRequestOutput
    {
        $campaignId = $input->campaignId;
        if ($campaignId <= 0) {
            throw new \InvalidArgumentException('Campaign ID is required.');
        }

        $requestId = $input->requestId;
        if ($requestId <= 0) {
            throw new \InvalidArgumentException('Request ID is required.');
        }

        $campaign = $this->campaignRepository->findById($campaignId);
        if (!$campaign) {
            throw new EntityNotFoundException('wolf-memberships.campaign', 'Campaign not found.');
        }

        $request = $this->requestRepository->findById($requestId);
        if (!$request) {
            throw new \Exception('Request not found.');
        }

        if ((int) $request->campaign_id !== $campaignId) {
            throw new \Exception('Request does not belong to the provided campaign.');
        }

        if ($request->status !== 'paid') {
            throw new \Exception('Only paid requests can receive invoice email.');
        }

        $downloadUrl = $this->invoice->url($request);

        $sent = $this->mailService->sendMail(
            $request->email,
            'membership/request-invoice',
            [
                'firstname' => $request->firstname,
                'lastname' => $request->lastname,
                'campaignName' => $campaign->title,
                'invoiceAmount' => $request->total_amount,
                'invoiceCurrency' => 'EUR',
                'invoiceDownloadUrl' => $downloadUrl,
                'requestId' => $requestId,
            ]
        );

        if (!$sent) {
            throw new \RuntimeException('Failed to send invoice email.');
        }

        return new SendInvoiceEmailFromRequestOutput(
            requestId: (int) $request->id,
            email: (string) $request->email,
        );
    }
}
