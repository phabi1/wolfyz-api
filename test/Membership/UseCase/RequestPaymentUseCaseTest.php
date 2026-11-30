<?php

namespace App\Test\Membership\UseCase;

use App\Core\Entity\EntityManager;
use App\Core\Entity\EntityRepositoryInterface;
use App\Core\UseCase\UseCaseBus;
use App\Membership\UseCase\Request\RequestPaymentUseCase;
use PHPUnit\Framework\TestCase;

class RequestPaymentUseCaseTest extends TestCase
{
    private array $calls = [];

    public function testPaymentPage(): void
    {
        $res = $this->useCase($this->request('approved'))->execute([
            'campaign_id' => 3,
            'request_id' => 7,
            'token' => 'secret-token',
        ]);

        $this->assertSame('approved', $res['status']);
        $this->assertSame([['id' => 'cb', 'title' => 'Carte bancaire', 'type' => 'credit_card']], $res['payment_methods']);
        $this->assertSame(15000, $res['total_amount']);
        $this->assertSame('wolf-memberships.calculate_registration_total', $this->calls[0][0]);
        $this->assertSame(500, $this->calls[0][1]['discount_amount']);
    }

    public function testWrongTokenOrCampaignIsNotFound(): void
    {
        $useCase = $this->useCase($this->request('approved'));

        $this->assertSame(['error' => RequestPaymentUseCase::ERROR_NOT_FOUND], $useCase->execute(['campaign_id' => 3, 'request_id' => 7, 'token' => 'other']));
        $this->assertSame(['error' => RequestPaymentUseCase::ERROR_NOT_FOUND], $useCase->execute(['campaign_id' => 3, 'request_id' => 7, 'token' => '']));
        $this->assertSame(['error' => RequestPaymentUseCase::ERROR_NOT_FOUND], $useCase->execute(['campaign_id' => 4, 'request_id' => 7, 'token' => 'secret-token']));
        $this->assertSame([], $this->calls, 'Nothing computed for a refused request');
    }

    public function testPay(): void
    {
        $res = $this->useCase($this->request('approved'))->execute([
            'campaign_id' => 3,
            'request_id' => 7,
            'token' => 'secret-token',
            'payment_method' => 'cb',
            'return_url' => 'https://site.test/resultat',
        ]);

        $this->assertSame(['redirect_url' => 'https://checkout.test/pay'], $res);
        [$name, $params] = $this->calls[1];
        $this->assertSame('wolf-memberships.pay', $name);
        $this->assertSame('cb', $params['payment_method']);
        $this->assertSame('https://site.test/resultat', $params['return_url']);
        $this->assertSame(15000, $params['pay']['total_amount']);
    }

    public function testPayNeedsAnApprovedRequest(): void
    {
        $res = $this->useCase($this->request('pending'))->execute([
            'campaign_id' => 3,
            'request_id' => 7,
            'token' => 'secret-token',
            'payment_method' => 'cb',
            'return_url' => 'https://site.test/resultat',
        ]);

        $this->assertSame(['error' => RequestPaymentUseCase::ERROR_NOT_APPROVED, 'status' => 'pending'], $res);
        $this->assertCount(1, $this->calls, 'Total computed, payment not started');
    }

    private function request(string $status): \stdClass
    {
        return (object) [
            'id' => 7,
            'campaign_id' => 3,
            'token' => 'secret-token',
            'status' => $status,
            'discount_amount' => 500,
            'data' => (object) ['participants' => [(object) ['birthdate' => '2010-01-01']]],
        ];
    }

    private function useCase(\stdClass $request): RequestPaymentUseCase
    {
        $campaign = (object) [
            'id' => 3,
            'title' => 'Saison',
            'settings' => (object) ['payment_methods' => [(object) ['id' => 'cb', 'title' => 'Carte bancaire', 'type' => 'credit_card']]],
        ];

        $requestRepository = $this->createMock(EntityRepositoryInterface::class);
        $requestRepository->method('findById')->willReturnCallback(fn ($id) => $id === 7 ? $request : null);
        $campaignRepository = $this->createMock(EntityRepositoryInterface::class);
        $campaignRepository->method('findById')->willReturnCallback(fn ($id) => (int) $id === 3 ? $campaign : null);

        $entityManager = $this->createMock(EntityManager::class);
        $entityManager->method('getRepository')->willReturnMap([
            ['wolf-memberships.campaign', $campaignRepository],
            ['wolf-memberships.request', $requestRepository],
        ]);

        $bus = $this->createMock(UseCaseBus::class);
        $bus->method('execute')->willReturnCallback(function (string $name, array $params) {
            $this->calls[] = [$name, $params];

            return $name === 'wolf-memberships.pay'
                ? ['redirect_url' => 'https://checkout.test/pay']
                : ['total_amount' => 15000, 'currency' => 'EUR', 'items' => []];
        });

        return new RequestPaymentUseCase($entityManager, $bus);
    }
}
