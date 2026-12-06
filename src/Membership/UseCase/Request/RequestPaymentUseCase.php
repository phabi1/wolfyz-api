<?php

namespace App\Membership\UseCase\Request;

use App\Billing\UseCase\CreatePaymentOutput;
use App\Core\Entity\EntityManager;
use App\Core\Entity\EntityRepositoryInterface;
use App\Core\UseCase\UseCaseBus;
use App\Core\UseCase\UseCaseInterface;

/**
 * Payment of a membership request from the website (payment page linked in
 * the approval email), authorized by the token of the request:
 *
 * - without payment_method: what the page shows (status, payment methods,
 *   amount);
 * - with payment_method (and return_url): starts the payment, returns the
 *   URL to redirect the payer to.
 *
 * @implements UseCaseInterface<RequestPaymentInput, RequestPaymentOutput>
 */
final class RequestPaymentUseCase implements UseCaseInterface
{
    public const ERROR_NOT_FOUND = 'not_found';
    public const ERROR_NOT_APPROVED = 'not_approved';

    private readonly EntityRepositoryInterface $campaignRepository;
    private readonly EntityRepositoryInterface $requestRepository;

    public function __construct(EntityManager $entityManager, private UseCaseBus $useCaseBus)
    {
        $this->campaignRepository = $entityManager->getRepository('wolf-memberships.campaign');
        $this->requestRepository = $entityManager->getRepository('wolf-memberships.request');
    }

    public function execute(object $input): RequestPaymentOutput
    {
        $request = $this->requestRepository->findById($input->requestId);
        $token = $input->token;
        // Unknown request, other campaign or wrong token: same answer
        if (!$request
            || (int) $request->campaign_id !== $input->campaignId
            || $token === ''
            || !hash_equals((string) $request->token, $token)
        ) {
            return RequestPaymentOutput::notFound();
        }

        $campaign = $this->campaignRepository->findById($request->campaign_id);
        if (!$campaign) {
            return RequestPaymentOutput::notFound();
        }

        /** @var CalculateRegistrationTotalOutput $total */
        $total = $this->useCaseBus->execute('wolf-memberships.calculate_registration_total', new CalculateRegistrationTotalInput(
            campaignId: (int) $campaign->id,
            participants: $request->data->participants ?? [],
            discountAmount: (int) ($request->discount_amount ?? 0),
        ));

        if (empty($input->paymentMethod)) {
            return RequestPaymentOutput::page(
                status: $request->status,
                paymentMethods: array_values(array_map(
                    fn ($method) => ['id' => $method->id, 'title' => $method->title ?? $method->id, 'type' => $method->type ?? null],
                    array_filter($campaign->settings->payment_methods ?? [], fn ($method) => isset($method->id)),
                )),
                totalAmount: $total->totalAmount,
                currency: $total->currency,
                items: $total->items,
            );
        }

        if ($request->status !== 'approved') {
            return RequestPaymentOutput::notApproved($request->status);
        }

        /** @var CreatePaymentOutput $res */
        $res = $this->useCaseBus->execute('wolf-memberships.pay', new PayInput(
            campaign: $campaign,
            request: $request,
            paymentMethod: $input->paymentMethod,
            pay: $total,
            returnUrl: $input->returnUrl,
        ));

        return RequestPaymentOutput::redirect($res->redirectUrl);
    }
}
