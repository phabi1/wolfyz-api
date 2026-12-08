<?php

namespace App\Membership\UseCase\Request;

use App\Core\Entity\Exception\EntityNotFoundException;
use App\Core\Entity\EntityRepositoryInterface;
use App\Core\UseCase\UseCaseInterface;
use App\Core\Entity\EntityManager;
use App\Membership\Request\PassSport;

/**
 * @implements UseCaseInterface<CalculateRegistrationTotalInput, CalculateRegistrationTotalOutput>
 */
final class CalculateRegistrationTotalUseCase implements UseCaseInterface
{
    private readonly EntityRepositoryInterface $campaignRepository;

    public function __construct(EntityManager $entityManager)
    {
        $this->campaignRepository = $entityManager->getRepository('wolf-memberships.campaign');
    }

    public function execute(object $input): CalculateRegistrationTotalOutput
    {
        $campaignId = $input->campaignId;
        if (!$campaignId) {
            throw new \InvalidArgumentException('Campaign ID is required.');
        }

        $campaign = $this->campaignRepository->findById($campaignId);

        if (!$campaign) {
            throw new EntityNotFoundException('wolf-memberships.campaign', 'Campaign not found.');
        }

        $licenses = $campaign->settings->licenses ?? [];
        $unitPrice = (int) ($campaign->settings->contribution_amount ?? 0);
        
        $participants = $input->participants;
        
        if (count($participants) > 2) {
            $unitPrice = $campaign->settings->contribution_family_amount ?? 0; // Apply the same unit price for more than 2 participants
        }

        $discountAmount = 0;
        $passSportAmount = (int) ($campaign->settings->pass_sport_amount ?? 0);

        $items = [];

        foreach ($participants as $index => $participant) {

            $participant = is_array($participant) ? (object) $participant : $participant;

            $birthdate = $participant->birthdate ?? '';

            $items[] = [
                'type' => 'participant',
                'participant_index' => $index,
                'name' => 'Cotisation',
                'amount' => $unitPrice,
                'currency' => 'EUR',
            ];

            $license = $this->selectGoodLicense($birthdate, $licenses);
            if ($license) {
                $items[] = [
                    'type' => 'fee',
                    'participant_index' => $index,
                    'name' => $license->title,
                    'amount' => $license->amount,
                    'currency' => 'EUR',
                ];
            }

            // Pass'Sport: deducted once the staff has validated the code.
            if ($passSportAmount > 0 && ($participant->pass_sport_status ?? null) === PassSport::STATUS_VALIDATED) {
                $items[] = [
                    'type' => 'discount',
                    'participant_index' => $index,
                    'name' => "Pass'Sport",
                    'amount' => -$passSportAmount,
                    'currency' => 'EUR',
                ];
            }
        }

        if ($input->discountAmount > 0) {
            $discountAmount = $input->discountAmount;
            $items[] = [
                'type' => 'discount',
                'participant_index' => null,
                'name' => 'Remise',
                'amount' => -$discountAmount,
                'currency' => 'EUR',
            ];
        }

        return new CalculateRegistrationTotalOutput(
            items: $items,
            totalAmount: max(0, (int) array_sum(array_column($items, 'amount'))),
            currency: 'EUR',
        );
    }

    /**
     * @param array<\stdClass> $licenses Of the campaign settings
     */
    private function selectGoodLicense(string $birthdate, array $licenses): \stdClass|null
    {
        if (empty($birthdate)) {
            return null;
        }

        if (empty($licenses)) {
            return null;
        }

        $birthDateTime = new \DateTime($birthdate);
        $year = (int) $birthDateTime->format('Y');

        foreach ($licenses as $license) {
            $yearMin = $license->year_min;
            $yearMax = $license->year_max;

            if (($yearMin === null || $year <= $yearMin) && ($yearMax === null || $year >= $yearMax)) {
                return $license;
            }
        }

        return null;
    }
}
