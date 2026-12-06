<?php

namespace App\Membership\UseCase\Request;

use App\Core\Config\Parameters;
use App\Core\Entity\EntityManager;
use App\Core\Entity\EntityRepositoryInterface;
use App\Core\UseCase\UseCaseInterface;

/**
 * Membership requests of a signed-in user ("Adhésions" section of the profile
 * page of the website): those made with their verified email.
 * Only what the user needs to see: no form data, files or pricing details.
 * The payment / edit links are the ones the user already got by email.
 *
 * @implements UseCaseInterface<GetUserRequestsInput, GetUserRequestsOutput>
 */
final class GetUserRequestsUseCase implements UseCaseInterface
{
    private readonly EntityRepositoryInterface $requestRepository;
    private readonly EntityRepositoryInterface $campaignRepository;
    private readonly ?string $paymentPageUrl;
    private readonly ?string $editPageUrl;

    public function __construct(EntityManager $entityManager, Parameters $parameters)
    {
        $this->requestRepository = $entityManager->getRepository('wolf-memberships.request');
        $this->campaignRepository = $entityManager->getRepository('wolf-memberships.campaign');
        $this->paymentPageUrl = $parameters->get('site_membership_request_payment_url') ?: null;
        $this->editPageUrl = $parameters->get('site_membership_request_edit_url') ?: null;
    }

    public function execute(object $input): GetUserRequestsOutput
    {
        $email = trim((string) $input->email);
        if ($email === '') {
            // Requests are only linked to an email: none without a verified one
            return new GetUserRequestsOutput();
        }

        $requests = $this->requestRepository->find(
            ['email' => ['eq' => $email]],
            ['sort' => 'id', 'order' => 'desc']
        );
        if ($requests === []) {
            return new GetUserRequestsOutput();
        }

        $campaigns = [];
        $campaignIds = array_values(array_unique(array_map(fn ($r) => (int) $r->campaign_id, $requests)));
        foreach ($this->campaignRepository->findByIds($campaignIds) as $campaign) {
            $campaigns[$campaign->id] = $campaign;
        }

        $items = [];
        foreach ($requests as $request) {
            $campaign = $campaigns[$request->campaign_id] ?? null;
            $items[] = [
                'id' => $request->id,
                'status' => $request->status,
                'total_amount' => $request->total_amount ?? null,
                'created_at' => $request->created_at ?? null,
                'campaign' => $campaign ? [
                    'id' => $campaign->id,
                    'title' => $campaign->title,
                    'start_date' => $campaign->start_date ?? null,
                    'end_date' => $campaign->end_date ?? null,
                ] : null,
                'participants' => $this->participants($request),
                'payment_url' => $request->status === 'approved' ? $this->url($this->paymentPageUrl, $request) : null,
                'edit_url' => $request->status === 'rejected' ? $this->url($this->editPageUrl, $request) : null,
            ];
        }

        return new GetUserRequestsOutput($items);
    }

    /** @return array<int, array{firstname: ?string, lastname: ?string}> */
    private function participants(\stdClass $request): array
    {
        $participants = $request->data->participants ?? [];
        if (!is_array($participants)) {
            return [];
        }

        $result = [];
        foreach ($participants as $participant) {
            $participant = (object) $participant;
            $result[] = [
                'firstname' => $participant->firstname ?? null,
                'lastname' => $participant->lastname ?? null,
            ];
        }

        return $result;
    }

    private function url(?string $page, \stdClass $request): ?string
    {
        if ($page === null || empty($request->token)) {
            return null;
        }

        return $page . '?' . http_build_query([
            'campaign_id' => $request->campaign_id,
            'request_id' => $request->id,
            'token' => $request->token,
        ]);
    }
}
