<?php

namespace App\Billing\UseCase;

use App\Billing\Entity\Repository\PaymentRepositoryInterface;
use App\Core\Entity\EntityManager;
use App\Core\UseCase\UseCaseInterface;

/**
 * @implements UseCaseInterface<GetBankAmountInput, int>
 */
final class GetBankAmountUseCase implements UseCaseInterface
{
    private readonly PaymentRepositoryInterface $paymentRepository;

    public function __construct(EntityManager $entityManager)
    {
        $paymentRepository = $entityManager->getRepository('wolf-billing.payment');
        if ($paymentRepository instanceof PaymentRepositoryInterface === false) {
            throw new \RuntimeException('Payment repository does not implement PaymentRepositoryInterface');
        }
        $this->paymentRepository = $paymentRepository;
    }

    public function execute(object $input)
    {
        return $this->paymentRepository->amount();
    }
}