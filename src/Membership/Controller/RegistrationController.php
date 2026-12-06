<?php


namespace App\Membership\Controller;

use App\Membership\UseCase\Request\GetRegistrationOutput;
use App\Core\Mvc\Controller\ApiController;
use App\Membership\UseCase\Request\CalculateRegistrationTotalInput;
use App\Membership\UseCase\Request\CalculateRegistrationTotalOutput;
use App\Membership\UseCase\Request\GetRegistrationInput;
use App\Membership\UseCase\Request\GetUserRequestsInput;
use App\Membership\UseCase\Request\RegisterToCampaignInput;
use App\Membership\UseCase\Request\RequestPaymentInput;
use App\Membership\UseCase\Request\RequestPaymentOutput;
use App\Membership\UseCase\Request\RequestPaymentUseCase;
use App\Membership\UseCase\Request\UpdateRequestInput;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;

class RegistrationController extends ApiController
{
    public function registrationAction(Request $request)
    {
        $campaignId = $request->attributes->get('campaign_id');

        $token = $request->query->get('token');

        /** @var GetRegistrationOutput $res */
        $res = $this->useCaseBus('wolf-memberships.get_registration_for_campaign', new GetRegistrationInput(
            campaignId: (int) $campaignId,
            requestId: (int) $request->query->get('request_id'),
            token: $token !== null ? (string) $token : null,
        ));

        // The request and its discount only when a request was asked for.
        $data = $this->serialize($res);
        unset($data['has_request']);
        if (!$res->hasRequest) {
            unset($data['request'], $data['discount']);
        }

        return $data;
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

        return $this->serialize($this->useCaseBus('wolf-memberships.get_user_requests', new GetUserRequestsInput(
            email: $identity->getVerifiedEmail(),
        )));
    }

    public function calculateTotalAction(Request $request)
    {
        
        $campaignId = $request->attributes->get('campaign_id');
        
        $payload = $request->getPayload()->all();

        $participants = $payload['participants'] ?? [];
        $discount = $payload['discount'] ?? 0;

        /** @var CalculateRegistrationTotalOutput $total */
        $total = $this->useCaseBus('wolf-memberships.calculate_registration_total', new CalculateRegistrationTotalInput(
            campaignId: (int) $campaignId,
            participants: is_array($participants) ? $participants : [],
            discountAmount: (int) $discount,
        ));

        return [
            'success' => true,
            'total_amount' => $total->totalAmount,
            'currency' => $total->currency,
            'pricing_breakdown' => $total->items,
        ];
    }

    public function registerAction(Request $request)
    {
        $campaignId = $request->attributes->get('campaign_id');
        $payload = $request->getPayload()->all();

        $requestId = $payload['request_id'] ?? null;
        $token = $payload['token'] ?? null;
        $discountAmount = (int) ($payload['discount'] ?? 0);
        $data = is_array($payload['data'] ?? null) ? $payload['data'] : [];
        $contact = [
            'firstname' => $data['contact']['firstname'] ?? null,
            'lastname' => $data['contact']['lastname'] ?? null,
            'email' => $data['contact']['email'] ?? null,
            'phone' => $data['contact']['phone'] ?? null,
        ];

        if ($requestId) {
            $this->useCaseBus('wolf-memberships.update_request', new UpdateRequestInput(
                campaignId: (int) $campaignId,
                requestId: (int) $requestId,
                token: $token !== null ? (string) $token : null,
                contact: $contact,
                data: $data,
                discountAmount: $discountAmount,
            ));
        } else {
            $this->useCaseBus('wolf-memberships.register_to_campaign', new RegisterToCampaignInput(
                campaignId: (int) $campaignId,
                contact: $contact,
                data: $data,
                discountAmount: $discountAmount,
            ));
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
        $res = $this->useCaseBus('wolf-memberships.request_payment', new RequestPaymentInput(
            campaignId: (int) $request->attributes->get('campaign_id'),
            requestId: (int) $request->attributes->get('request_id'),
            token: (string) $request->query->get('token', ''),
        ));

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
            $res = $this->useCaseBus('wolf-memberships.request_payment', new RequestPaymentInput(
                campaignId: (int) $request->attributes->get('campaign_id'),
                requestId: (int) $request->attributes->get('request_id'),
                token: (string) ($payload['token'] ?? ''),
                paymentMethod: (string) $payload['payment_method'],
                returnUrl: (string) $payload['return_url'],
            ));
        } catch (\InvalidArgumentException $e) {
            return new JsonResponse(['message' => $e->getMessage()], 400);
        }

        return $this->paymentResponse($res);
    }

    /**
     * @return JsonResponse|array<string, mixed>
     */
    private function paymentResponse(RequestPaymentOutput $res): JsonResponse|array
    {
        return match ($res->error) {
            RequestPaymentUseCase::ERROR_NOT_FOUND => new JsonResponse(['message' => 'Request not found'], 404),
            RequestPaymentUseCase::ERROR_NOT_APPROVED => new JsonResponse(['message' => 'The request is not approved', 'status' => $res->status], 409),
            // The page or the redirection: the null properties are left out.
            default => $this->serialize($res, skipNull: true),
        };
    }
}
