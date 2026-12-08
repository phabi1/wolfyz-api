<?php

namespace App\Membership\Controller;

use App\Core\Security\Identity;
use App\Membership\UseCase\Request\CountRequestStatusInput;
use App\Membership\UseCase\Request\DownloadInvoiceFromRequestInput;
use App\Membership\UseCase\Request\DownloadInvoiceFromRequestOutput;
use App\Membership\UseCase\Request\GetHistoryOfRequestInput;
use App\Membership\UseCase\Request\GetHistoryOfRequestOutput;
use App\Membership\UseCase\Request\MarkAsApprovedRequestInput;
use App\Membership\UseCase\Request\MarkAsCancelledRequestInput;
use App\Membership\UseCase\Request\MarkAsPaidRequestInput;
use App\Membership\UseCase\Request\MarkAsRejectedRequestInput;
use App\Membership\UseCase\Request\ResendPaymentInput;
use App\Membership\UseCase\Request\SendInvoiceEmailFromRequestInput;
use App\Membership\UseCase\Request\SetPassSportStatusInput;
use App\Membership\UseCase\Request\SetPassSportStatusOutput;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Response;

class RequestController extends AbstractCampaignController
{

    protected $entityName = 'wolf-memberships.request';

    public function approveAction(Request $request)
    {
        $campaignId = $request->attributes->get('campaign_id');
        $requestId = $request->attributes->get('request_id');
        if (!$campaignId || !$requestId) {
            return [
                'success' => false,
                'message' => 'Missing campaign_id or request_id parameter.'
            ];
        }

        $this->useCaseBus('wolf-memberships.approve_request', new MarkAsApprovedRequestInput(
            campaignId: (int) $campaignId,
            requestId: (int) $requestId,
            userId: $this->callerId($request),
        ));

        return [
            'success' => true,
            'message' => 'Request approved successfully.'
        ];
    }

    public function rejectAction(Request $request)
    {
        $campaignId = $request->attributes->get('campaign_id');
        $requestId = $request->attributes->get('request_id');
        if (!$campaignId || !$requestId) {
            return [
                'success' => false,
                'message' => 'Missing campaign_id or request_id parameter.'
            ];
        }

        $payload = $request->getPayload()->all();

        $this->useCaseBus('wolf-memberships.reject_request', new MarkAsRejectedRequestInput(
            campaignId: (int) $campaignId,
            requestId: (int) $requestId,
            userId: $this->callerId($request),
            reason: (string) ($payload['reason'] ?? ''),
        ));

        return [
            'success' => true,
            'message' => 'Request rejected successfully.'
        ];
    }

    public function cancelAction(Request $request)
    {
        $campaignId = $request->attributes->get('campaign_id');
        $requestId = $request->attributes->get('request_id');
        if (!$campaignId || !$requestId) {
            return [
                'success' => false,
                'message' => 'Missing campaign_id or request_id parameter.'
            ];
        }

        $this->useCaseBus('wolf-memberships.cancel_request', new MarkAsCancelledRequestInput(
            campaignId: (int) $campaignId,
            requestId: (int) $requestId,
            userId: $this->callerId($request),
        ));

        return [
            'success' => true,
            'message' => 'Request canceled successfully.'
        ];
    }

    public function paidAction(Request $request)
    {
        $campaignId = $request->attributes->get('campaign_id');
        $requestId = $request->attributes->get('request_id');
        if (!$campaignId || !$requestId) {
            return [
                'success' => false,
                'message' => 'Missing campaign_id or request_id parameter.'
            ];
        }

        $this->useCaseBus('wolf-memberships.paid_request', new MarkAsPaidRequestInput(
            campaignId: (int) $campaignId,
            requestId: (int) $requestId,
            userId: $this->callerId($request),
        ));

        return [
            'success' => true,
            'message' => 'Request marked as paid successfully.'
        ];
    }

    public function historyAction(Request $request)
    {
        $requestId = $request->attributes->get('request_id');
        if (!$requestId) {
            return [
                'success' => false,
                'message' => 'Missing request_id parameter.'
            ];
        }

        /** @var GetHistoryOfRequestOutput $history */
        $history = $this->useCaseBus('wolf-memberships.get_history_of_request', new GetHistoryOfRequestInput(
            requestId: (int) $requestId,
        ));

        return [
            'success' => true,
            'items' => $history->items
        ];
    }

    public function resendPaymentAction(Request $request)
    {
        $campaignId = $request->attributes->get('campaign_id');
        $requestId = $request->attributes->get('request_id');
        if (!$campaignId || !$requestId) {
            return [
                'success' => false,
                'message' => 'Missing campaign_id or request_id parameter.'
            ];
        }

        $this->useCaseBus('wolf-memberships.resend_payment', new ResendPaymentInput(
            requestId: (int) $requestId,
            userId: $this->callerId($request),
        ));

        return [
            'success' => true,
            'message' => 'Payment resent successfully.'
        ];
    }

    /**
     * POST {status: validated|refused}: the staff checks the Pass'Sport code of a participant.
     *
     * @return array<string, mixed>|JsonResponse
     */
    public function passSportAction(Request $request): array|JsonResponse
    {
        $campaignId = (int) $request->attributes->get('campaign_id');
        $requestId = (int) $request->attributes->get('request_id');
        $index = (int) $request->attributes->get('participant_index');
        $status = $request->getPayload()->get('status');

        try {
            /** @var SetPassSportStatusOutput $res */
            $res = $this->useCaseBus('wolf-memberships.set_pass_sport_status', new SetPassSportStatusInput(
                campaignId: $campaignId,
                requestId: $requestId,
                participantIndex: $index,
                status: is_string($status) ? $status : '',
            ));
        } catch (\InvalidArgumentException $e) {
            return new JsonResponse(['success' => false, 'message' => $e->getMessage()], 400);
        }

        return [
            'success' => true,
            'status' => $res->status,
        ];
    }

    public function sendInvoiceEmailAction(Request $request)
    {
        $campaignId = $request->attributes->get('campaign_id');
        $requestId = $request->attributes->get('request_id');
        if (!$campaignId || !$requestId) {
            return [
                'success' => false,
                'message' => 'Missing campaign_id or request_id parameter.'
            ];
        }

        $this->useCaseBus('wolf-memberships.send_invoice_email_from_request', new SendInvoiceEmailFromRequestInput(
            campaignId: (int) $campaignId,
            requestId: (int) $requestId,
        ));

        return [
            'success' => true,
            'message' => 'Invoice email sent successfully.',
        ];
    }

    public function downloadInvoiceAction(Request $request)
    {
        $campaignId = (int) $request->attributes->get('campaign_id');
        $requestId = (int) $request->attributes->get('request_id');
        $token = (string) $request->query->get('token', '');

        /** @var DownloadInvoiceFromRequestOutput $result */
        $result = $this->useCaseBus('wolf-memberships.download_invoice_from_request', new DownloadInvoiceFromRequestInput(
            campaignId: $campaignId,
            requestId: $requestId,
            token: $token,
        ));

        return new Response(
            $result->content,
            200,
            [
                'Content-Type' => $result->mimeType,
                'Content-Disposition' => 'inline; filename="' . $result->filename . '"',
                'Cache-Control' => 'private, no-store, no-cache, must-revalidate',
                'Pragma' => 'no-cache',
            ]
        );
    }

    public function countStatusAction(Request $request)
    {
        $campaignId = (int) $request->attributes->get('campaign_id');
        $res = $this->useCaseBus('wolf-memberships.count-request-status', new CountRequestStatusInput(
            campaignId: $campaignId,
        ));

        return $this->serialize($res);
    }

    /** Id of the authenticated caller (a user, or an OAuth client acting on its own behalf). */
    private function callerId(Request $request): ?string
    {
        $identity = $request->attributes->get('_identity');

        return $identity instanceof Identity ? (string) $identity->getId() : null;
    }
}
