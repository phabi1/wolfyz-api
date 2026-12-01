<?php


namespace App\Membership\Controller;

use App\Core\Mvc\Controller\ApiController;
use App\Membership\UseCase\Request\RequestPaymentUseCase;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;

class RegistrationController extends ApiController
{
    public function registrationAction(Request $request)
    {
        $campaignId = $request->attributes->get('campaign_id');

        $res = $this->useCaseBus('wolf-memberships.get_registration_for_campaign', [
            'campaign_id' => $campaignId,
            'request_id' => $request->query->get('request_id'),
            'token' => $request->query->get('token')
        ]);

        return $res;
    }

    /**
     * Membership requests of the signed-in user (their own access token).
     */
    public function mineAction(Request $request)
    {
        $identity = $request->attributes->get('_identity');
        if (!$identity instanceof \App\Core\Security\Identity || !$identity->isUser()) {
            return new JsonResponse(['message' => 'Forbidden'], 403);
        }

        return $this->useCaseBus('wolf-memberships.get_user_requests', [
            'email' => $identity->getVerifiedEmail(),
        ]);
    }

    public function calculateTotalAction(Request $request)
    {
        
        $campaignId = $request->attributes->get('campaign_id');
        
        $payload = $request->getPayload()->all();

        $participants = $payload['participants'] ?? [];
        $discount = $payload['discount'] ?? 0;

        $total = $this->useCaseBus('wolf-memberships.calculate_registration_total', [
            'campaign_id' => $campaignId,
            'participants' => $participants,
            'discount_amount' => $discount,
        ]);

        return [
            'success' => true,
            'total_amount' => $total['total_amount'] ?? 0,
            'currency' => $total['currency'] ?? 'EUR',
            'pricing_breakdown' => $total['items'] ?? [],
        ];
    }

    public function registerAction(Request $request)
    {
        $campaignId = $request->attributes->get('campaign_id');
        $payload = $request->getPayload()->all();

        $requestId = $payload['request_id'] ?? null;
        $token = $payload['token'] ?? null;
        $discountAmount = (int) ($payload['discount'] ?? 0);

        if ($requestId) {
            $this->useCaseBus('wolf-memberships.update_request', [
                'campaign_id' => $campaignId,
                'request_id' => $requestId,
                'token' => $token,
                'contact' => [
                    'firstname' => $payload['data']['contact']['firstname'] ?? null,
                    'lastname' => $payload['data']['contact']['lastname'] ?? null,
                    'email' => $payload['data']['contact']['email'] ?? null,
                    'phone' => $payload['data']['contact']['phone'] ?? null,
                ],
                'data' => $payload['data'] ?? [],
                'discount_amount' => $discountAmount,
            ]);
        } else {
            $this->useCaseBus('wolf-memberships.register_to_campaign', [
                'campaign_id' => $campaignId,
                'contact' => [
                    'firstname' => $payload['data']['contact']['firstname'] ?? null,
                    'lastname' => $payload['data']['contact']['lastname'] ?? null,
                    'email' => $payload['data']['contact']['email'] ?? null,
                    'phone' => $payload['data']['contact']['phone'] ?? null,
                ],
                'data' => $payload['data'] ?? [],
                'discount_amount' => $discountAmount,
            ]);
        }

        return [
            'success' => true,
        ];
    }

    /**
     * GET ?token=: status of the request, payment methods and amount.
     */
    public function paymentAction(Request $request)
    {
        $res = $this->useCaseBus('wolf-memberships.request_payment', [
            'campaign_id' => $request->attributes->get('campaign_id'),
            'request_id' => $request->attributes->get('request_id'),
            'token' => (string) $request->query->get('token', ''),
        ]);

        return $this->paymentResponse($res);
    }

    /**
     * POST {token, payment_method, return_url}: starts the payment, returns
     * {redirect_url}.
     */
    public function payAction(Request $request)
    {
        $payload = $request->getPayload()->all();
        if (empty($payload['payment_method']) || empty($payload['return_url'])) {
            return new JsonResponse(['message' => 'payment_method and return_url are required'], 400);
        }

        try {
            $res = $this->useCaseBus('wolf-memberships.request_payment', [
                'campaign_id' => $request->attributes->get('campaign_id'),
                'request_id' => $request->attributes->get('request_id'),
                'token' => (string) ($payload['token'] ?? ''),
                'payment_method' => (string) $payload['payment_method'],
                'return_url' => (string) $payload['return_url'],
            ]);
        } catch (\InvalidArgumentException $e) {
            return new JsonResponse(['message' => $e->getMessage()], 400);
        }

        return $this->paymentResponse($res);
    }

    private function paymentResponse(array $res)
    {
        return match ($res['error'] ?? null) {
            RequestPaymentUseCase::ERROR_NOT_FOUND => new JsonResponse(['message' => 'Request not found'], 404),
            RequestPaymentUseCase::ERROR_NOT_APPROVED => new JsonResponse(['message' => 'The request is not approved', 'status' => $res['status'] ?? null], 409),
            default => $res,
        };
    }
}
