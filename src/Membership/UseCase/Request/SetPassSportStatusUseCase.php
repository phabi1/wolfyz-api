<?php

namespace App\Membership\UseCase\Request;

use App\Core\Entity\EntityManager;
use App\Core\Entity\EntityRepositoryInterface;
use App\Core\UseCase\UseCaseInterface;
use App\Membership\Request\PassSport;

/**
 * The staff validates or refuses the Pass'Sport code of a participant of a pending request.
 * A validated code is deducted from the price (see CalculateRegistrationTotalUseCase).
 *
 * @implements UseCaseInterface<SetPassSportStatusInput, SetPassSportStatusOutput>
 */
final class SetPassSportStatusUseCase implements UseCaseInterface
{
    private readonly EntityRepositoryInterface $requestRepository;

    public function __construct(EntityManager $entityManager)
    {
        $this->requestRepository = $entityManager->getRepository('wolf-memberships.request');
    }

    public function execute(object $input): SetPassSportStatusOutput
    {
        if (!in_array($input->status, [PassSport::STATUS_VALIDATED, PassSport::STATUS_REFUSED], true)) {
            throw new \InvalidArgumentException('Invalid Pass\'Sport status.');
        }

        $request = $this->requestRepository->findById($input->requestId);
        if (!$request || (int) $request->campaign_id !== $input->campaignId) {
            throw new \InvalidArgumentException('Request not found.');
        }

        if ($request->status !== 'pending') {
            throw new \InvalidArgumentException('The Pass\'Sport can only be checked on a pending request.');
        }

        /** @var array<string, mixed> $data */
        $data = json_decode(json_encode($request->data ?? new \stdClass(), JSON_THROW_ON_ERROR), true, 512, JSON_THROW_ON_ERROR) ?: [];
        $participant = $data['participants'][$input->participantIndex] ?? null;
        if (!is_array($participant) || PassSport::normalizeCode($participant['pass_sport_code'] ?? null) === null) {
            throw new \InvalidArgumentException('This participant has no Pass\'Sport code.');
        }

        $data['participants'][$input->participantIndex]['pass_sport_status'] = $input->status;

        $this->requestRepository->update($input->requestId, ['data' => $data]);

        return new SetPassSportStatusOutput(status: $input->status);
    }
}
