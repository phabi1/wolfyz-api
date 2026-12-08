<?php

namespace App\Test\Membership\UseCase;

use App\Core\Entity\EntityManager;
use App\Core\Entity\EntityRepositoryInterface;
use App\Membership\UseCase\Request\CalculateRegistrationTotalInput;
use App\Membership\UseCase\Request\CalculateRegistrationTotalOutput;
use App\Membership\UseCase\Request\CalculateRegistrationTotalUseCase;
use PHPUnit\Framework\TestCase;

class CalculateRegistrationTotalUseCaseTest extends TestCase
{
    public function testValidatedPassSportIsDeducted(): void
    {
        $res = $this->calculate([
            ['birthdate' => '2010-05-01', 'pass_sport_code' => 'AB12', 'pass_sport_status' => 'validated'],
            ['birthdate' => '2010-05-01', 'pass_sport_code' => 'CD34', 'pass_sport_status' => 'pending'],
            ['birthdate' => '2010-05-01', 'pass_sport_code' => 'EF56', 'pass_sport_status' => 'refused'],
        ]);

        // 3 participants: family price 12000 + licence 4678 each, one Pass'Sport of 5000.
        $this->assertSame(3 * (12000 + 4678) - 5000, $res->totalAmount);
        $passSport = array_values(array_filter($res->items, fn ($item) => $item['name'] === "Pass'Sport"));
        $this->assertCount(1, $passSport);
        $this->assertSame(['type' => 'discount', 'participant_index' => 0, 'name' => "Pass'Sport", 'amount' => -5000, 'currency' => 'EUR'], $passSport[0]);
    }

    public function testNoPassSportAmountMeansNoDeduction(): void
    {
        $res = $this->calculate([['birthdate' => '2010-05-01', 'pass_sport_status' => 'validated']], passSportAmount: null);

        $this->assertSame(13200 + 4678, $res->totalAmount);
    }

    public function testStaffDiscountAndTotalNeverNegative(): void
    {
        $res = $this->calculate([['birthdate' => '2010-05-01']], discount: 1000);
        $this->assertSame(13200 + 4678 - 1000, $res->totalAmount);

        $res = $this->calculate([['birthdate' => '2010-05-01', 'pass_sport_status' => 'validated']], discount: 20000);
        $this->assertSame(0, $res->totalAmount);
    }

    /**
     * @param array<int, array<string, mixed>> $participants
     */
    private function calculate(array $participants, ?int $passSportAmount = 5000, int $discount = 0): CalculateRegistrationTotalOutput
    {
        $settings = (object) [
            'contribution_amount' => 13200,
            'contribution_family_amount' => 12000,
            'licenses' => [(object) ['title' => 'Licence', 'amount' => 4678, 'year_min' => 2014, 'year_max' => null]],
        ];
        if ($passSportAmount !== null) {
            $settings->pass_sport_amount = $passSportAmount;
        }

        $campaignRepository = $this->createMock(EntityRepositoryInterface::class);
        $campaignRepository->method('findById')->willReturn((object) ['id' => 3, 'settings' => $settings]);
        $entityManager = $this->createMock(EntityManager::class);
        $entityManager->method('getRepository')->willReturn($campaignRepository);

        return (new CalculateRegistrationTotalUseCase($entityManager))->execute(new CalculateRegistrationTotalInput(
            campaignId: 3,
            participants: $participants,
            discountAmount: $discount,
        ));
    }
}
