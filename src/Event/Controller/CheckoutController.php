<?php

namespace App\Event\Controller;

use App\Core\Entity\Exception\EntityNotFoundException;
use App\Core\Mvc\Controller\EntityController;
use App\Event\UseCase\PaidCheckoutInput;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;

class CheckoutController extends EntityController
{
    protected $entityName = 'wolf-events.checkout';

    /**
     * Marks a registration as paid when its payment arrives outside of
     * HelloAsso (check, bank transfer: reference EVT-<checkout id>).
     */
    public function paidAction(Request $request)
    {
        try {
            $this->useCaseBus('wolf-events.paid_checkout', new PaidCheckoutInput(
                checkoutId: (int) $request->attributes->get('checkout_id'),
                eventId: (int) $request->attributes->get('id'),
            ));
        } catch (EntityNotFoundException $e) {
            return new JsonResponse(['message' => 'Checkout not found'], 404);
        }

        return ['success' => true];
    }
}