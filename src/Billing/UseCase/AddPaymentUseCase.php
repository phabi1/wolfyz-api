<?php

namespace App\Billing\UseCase;

use App\Core\Entity\EntityRepositoryInterface;
use App\Core\UseCase\UseCaseInterface;
use App\Core\Entity\EntityManager;

/**
 * @implements UseCaseInterface<AddPaymentInput, \stdClass>
 */
final class AddPaymentUseCase implements UseCaseInterface
{
    private readonly EntityRepositoryInterface $paymentRepository;

    public function __construct(EntityManager $entityManager)
    {
        $this->paymentRepository = $entityManager->getRepository('wolf-billing.payment');
    }

    public function execute(object $input)
    {
        $data = [
            'amount' => $input->amount,
            'currency' => $input->currency,
            'type' => $input->type,
            'payment_method' => $input->paymentMethod,
            'payer_firstname' => $input->payer['firstname'],
            'payer_lastname' => $input->payer['lastname'],
            'payer_email' => $input->payer['email'],
            'payed_at' => $input->payedAt,
            'external_id' => $input->externalId,
            'created_at' => time(),
            'updated_at' => time(),
            'meta' => $input->meta,
        ];

        $item = $this->paymentRepository->insert($data);

        return $item;
    }
}