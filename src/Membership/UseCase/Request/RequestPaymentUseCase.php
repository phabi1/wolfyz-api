<?php

namespace App\Membership\UseCase\Request;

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
 */
class RequestPaymentUseCase implements UseCaseInterface
{
    public const ERROR_NOT_FOUND = 'not_found';
    public const ERROR_NOT_APPROVED = 'not_approved';

    private EntityRepositoryInterface $campaignRepository;
    private EntityRepositoryInterface $requestRepository;

    public function __construct(EntityManager $entityManager, private UseCaseBus $useCaseBus)
    {
        $this->campaignRepository = $entityManager->getRepository('wolf-memberships.campaign');
        $this->requestRepository = $entityManager->getRepository('wolf-memberships.request');
    }

    /**
     * @param array{campaign_id?: int|string, request_id?: int|string, token?: string, payment_method?: string, return_url?: string} $params
     * @return array{error?: string, status?: string, payment_methods?: array, total_amount?: int, currency?: string, items?: array, redirect_url?: string}
     */
    public function execute(array $params = []): array
    {
        $request = $this->requestRepository->findById((int) ($params['request_id'] ?? 0));
        $token = (string) ($params['token'] ?? '');
        // Unknown request, other campaign or wrong token: same answer
        if (!$request
            || (int) $request->campaign_id !== (int) ($params['campaign_id'] ?? 0)
            || $token === ''
            || !hash_equals((string) $request->token, $token)
        ) {
            return ['error' => self::ERROR_NOT_FOUND];
        }

        $campaign = $this->campaignRepository->findById($request->campaign_id);
        if (!$campaign) {
            return ['error' => self::ERROR_NOT_FOUND];
        }

        $total = $this->useCaseBus->execute('wolf-memberships.calculate_registration_total', [
            'campaign_id' => $campaign->id,
            'participants' => $request->data->participants ?? [],
            'discount_amount' => $request->discount_amount ?? 0,
        ]);

        if (empty($params['payment_method'])) {
            return [
                'status' => $request->status,
                'payment_methods' => array_values(array_map(
                    fn ($method) => ['id' => $method->id, 'title' => $method->title ?? $method->id, 'type' => $method->type ?? null],
                    array_filter($campaign->settings->payment_methods ?? [], fn ($method) => isset($method->id)),
                )),
                'total_amount' => (int) ($total['total_amount'] ?? 0),
                'currency' => $total['currency'] ?? 'EUR',
                'items' => $total['items'] ?? [],
            ];
        }

        if ($request->status !== 'approved') {
            return ['error' => self::ERROR_NOT_APPROVED, 'status' => $request->status];
        }

        $res = $this->useCaseBus->execute('wolf-memberships.pay', [
            'campaign' => $campaign,
            'request' => $request,
            'payment_method' => (string) $params['payment_method'],
            'pay' => $total,
            'return_url' => $params['return_url'] ?? null,
        ]);

        return ['redirect_url' => $res['redirect_url'] ?? null];
    }
}
