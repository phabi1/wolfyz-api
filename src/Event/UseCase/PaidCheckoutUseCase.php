<?php

namespace App\Event\UseCase;

use App\Core\Entity\EntityManager;
use App\Core\Entity\Exception\EntityNotFoundException;
use App\Core\UseCase\UseCaseInterface;
use App\Event\Entity\Repository\CheckoutRepository;
use App\Event\Model\CheckoutStatus;

/**
 * @implements UseCaseInterface<PaidCheckoutInput, void>
 */
final class PaidCheckoutUseCase implements UseCaseInterface
{
    private readonly CheckoutRepository $checkoutRepository;

    public function __construct(EntityManager $entityManager)
    {
        $checkoutRepository = $entityManager->getRepository('wolf-events.checkout');
        if (!($checkoutRepository instanceof CheckoutRepository)) {
            throw new \Exception("Checkout repository must be instance of CheckoutRepository");
        }
        $this->checkoutRepository = $checkoutRepository;
    }

    public function execute(object $input)
    {
        $checkoutId = $input->checkoutId;
        if (!$checkoutId) {
            throw new \Exception("Checkout ID is required");
        }

        $checkout = $this->checkoutRepository->findById($checkoutId);
        // event_id: called for a given event (club app), the checkout must
        // belong to it.
        if (!$checkout || ($input->eventId !== null && (int) $checkout->event_id !== $input->eventId)) {
            throw new EntityNotFoundException('wolf-events.checkout', "Checkout not found");
        }

        if ($checkout->status === CheckoutStatus::PAID) {
            return;
        }

        $data = [
            'status' => CheckoutStatus::PAID,
            'payed_at' => $input->payedAt ?? time(),
            'updated_at' => time(),
        ];

        if ($input->paymentId !== null) {
            $data['billing_payment_id'] = $input->paymentId;
        }

        $this->checkoutRepository->update($checkoutId, $data);
    }
}