<?php

namespace App\Event\UseCase;

use App\Core\Entity\EntityManager;
use App\Core\Entity\Exception\EntityNotFoundException;
use App\Core\UseCase\UseCaseInterface;
use App\Event\Entity\Repository\CheckoutRepository;
use App\Event\Model\CheckoutStatus;

class PaidCheckoutUseCase implements UseCaseInterface
{
    private $checkoutRepository;

    public function __construct(EntityManager $entityManager)
    {
        $checkoutRepository = $entityManager->getRepository('wolf-events.checkout');
        if (!($checkoutRepository instanceof CheckoutRepository)) {
            throw new \Exception("Checkout repository must be instance of CheckoutRepository");
        }
        $this->checkoutRepository = $checkoutRepository;
    }

    public function execute(array $params = [])
    {
        $checkoutId = $params['id'] ?? null;
        if (!$checkoutId) {
            throw new \Exception("Checkout ID is required");
        }

        $checkout = $this->checkoutRepository->findById($checkoutId);
        // event_id: called for a given event (club app), the checkout must
        // belong to it.
        if (!$checkout || (isset($params['event_id']) && (int) $checkout->event_id !== (int) $params['event_id'])) {
            throw new EntityNotFoundException('wolf-events.checkout', "Checkout not found");
        }

        if ($checkout->status === CheckoutStatus::PAID) {
            return;
        }

        $data = [
            'status' => CheckoutStatus::PAID,
            'payed_at' => $params['payed_at'] ?? time(),
            'updated_at' => time(),
        ];

        if (isset($params['payment_id'])) {
            $data['billing_payment_id'] = $params['payment_id'];
        }

        $this->checkoutRepository->update($checkoutId, $data);
    }
}