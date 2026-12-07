<?php

namespace App\Event\Controller;

use App\Core\Entity\Exception\EntityNotFoundException;
use App\Core\Mvc\Controller\EntityController;
use App\Event\UseCase\CancelParticipantsInput;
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

    /**
     * Cancels participants of a registration. Body: {"participant_ids": [..]}.
     * The registration is cancelled too when none of its participants is left.
     *
     * @return JsonResponse|array{success: bool}
     */
    public function cancelAction(Request $request): JsonResponse|array
    {
        $ids = $request->getPayload()->all()['participant_ids'] ?? [];
        if (!is_array($ids)) {
            return new JsonResponse(['message' => 'participant_ids must be a list'], 400);
        }

        try {
            $this->useCaseBus('wolf-events.cancel_participants', new CancelParticipantsInput(
                eventId: (int) $request->attributes->get('id'),
                checkoutId: (int) $request->attributes->get('checkout_id'),
                participantIds: array_values(array_map('intval', $ids)),
            ));
        } catch (EntityNotFoundException $e) {
            return new JsonResponse(['message' => 'Checkout not found'], 404);
        } catch (\InvalidArgumentException $e) {
            return new JsonResponse(['message' => $e->getMessage()], 400);
        }

        return ['success' => true];
    }
}
