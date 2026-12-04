<?php

namespace App\Membership\Request;

use App\Core\Config\Parameters;
use App\Core\Mail\Mailer;

/**
 * Emails sent when a membership request is submitted, updated or
 * cancelled: the confirmation ("Bienvenue !") and the cancellation notice
 * to the member, and the notice to the club.
 */
class RequestMails
{
    public function __construct(
        private Mailer $mailer,
        private Parameters $parameters,
    ) {
    }

    public function sendConfirmation($campaign, $request): bool
    {
        $editPageUrl = $this->parameters->get('site_membership_request_edit_url');
        if (!$editPageUrl) {
            throw new \Exception('Membership request edit page is not configured.');
        }
        $contactEmail = $this->contactEmail();

        return $this->mailer->sendMail($request->email, 'membership/request-confirmation', [
            'editUrl' => $editPageUrl . "?campaign_id={$campaign->id}&request_id={$request->id}&token={$request->token}",
            'contactEmail' => $contactEmail,
        ], $contactEmail ? ['reply_to' => ['email' => $contactEmail]] : []);
    }

    /**
     * Tells the club about the request, at its contact address. Nothing is
     * sent while no contact address is configured.
     */
    public function sendNewRequest($campaign, $request): bool
    {
        $contactEmail = $this->contactEmail();
        if (!$contactEmail) {
            return true;
        }
        $clubUrl = $this->parameters->get('club_url');

        return $this->mailer->sendMail($contactEmail, 'membership/new-request', [
            'campaignName' => $campaign->title,
            'memberName' => $request->firstname . ' ' . $request->lastname,
            'memberEmail' => $request->email,
            'requestId' => $request->id,
            'adminUrl' => $clubUrl
                ? rtrim($clubUrl, '/') . "/membership/campaign/{$campaign->id}/requests/{$request->id}"
                : null,
        ], $request->email ? ['reply_to' => ['email' => $request->email]] : []);
    }

    /**
     * Tells the member their request was cancelled, with the club's
     * contact address to answer.
     */
    public function sendCancellation(?object $campaign, object $request): bool
    {
        $contactEmail = $this->contactEmail();

        return $this->mailer->sendMail($request->email, 'membership/request-cancelled', [
            'campaignName' => $campaign?->title,
            'contactEmail' => $contactEmail,
        ], $contactEmail ? ['reply_to' => ['email' => $contactEmail]] : []);
    }

    private function contactEmail(): ?string
    {
        return $this->parameters->get('contact_email') ?: null;
    }
}
