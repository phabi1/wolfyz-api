<?php

namespace App\Event\UseCase\Registration;

use App\Billing\UseCase\CreatePaymentOutput;
use App\Core\Entity\EntityManager;
use App\Core\Entity\EntityRepositoryInterface;
use App\Core\UseCase\UseCaseBus;
use App\Core\UseCase\UseCaseInterface;
use App\Event\Model\CheckoutStatus;
use App\Event\Model\PaymentMethods;

/**
 * Payment page of an event registration on the website (link given after
 * registering and in "My registrations"), authorized by the token of the
 * registration:
 *
 * - without payment_method: what the page shows (status, amount, event,
 *   participants, payment methods);
 * - with payment_method: starts the payment, returns the URL to redirect the
 *   payer to.
 *
 * @implements UseCaseInterface<CheckoutPaymentInput, CheckoutPaymentOutput>
 */
final class CheckoutPaymentUseCase implements UseCaseInterface
{
    public const ERROR_NOT_FOUND = 'not_found';
    public const ERROR_NOT_PENDING = 'not_pending';
    public const ERROR_PAYMENT_METHOD = 'invalid_payment_method';

    private readonly EntityRepositoryInterface $checkoutRepository;
    private readonly EntityRepositoryInterface $eventRepository;
    private readonly EntityRepositoryInterface $participantRepository;
    private readonly EntityRepositoryInterface $ticketRepository;

    public function __construct(EntityManager $entityManager, private UseCaseBus $useCaseBus)
    {
        $this->checkoutRepository = $entityManager->getRepository('wolf-events.checkout');
        $this->eventRepository = $entityManager->getRepository('wolf-events.event');
        $this->participantRepository = $entityManager->getRepository('wolf-events.participant');
        $this->ticketRepository = $entityManager->getRepository('wolf-events.ticket');
    }

    public function execute(object $input): CheckoutPaymentOutput
    {
        $checkout = $this->checkoutRepository->findById($input->checkoutId);
        $token = $input->token;
        // Unknown registration, other event or wrong token: same answer.
        if (!$checkout
            || (int) $checkout->event_id !== $input->eventId
            || $token === ''
            || !is_string($checkout->token ?? null)
            || !hash_equals($checkout->token, $token)
        ) {
            return CheckoutPaymentOutput::error(self::ERROR_NOT_FOUND);
        }

        $event = $this->eventRepository->findById($checkout->event_id);
        if (!$event) {
            return CheckoutPaymentOutput::error(self::ERROR_NOT_FOUND);
        }

        if (!$input->startPayment) {
            return $this->page($checkout, $event);
        }

        if ($checkout->status !== CheckoutStatus::PENDING || (int) $checkout->amount <= 0) {
            return CheckoutPaymentOutput::notPending(self::ERROR_NOT_PENDING, $checkout->status);
        }

        $method = null;
        if (PaymentMethods::of($event) !== []) {
            $method = PaymentMethods::choose($event, $input->paymentMethod);
            if ($method === null) {
                return CheckoutPaymentOutput::error(self::ERROR_PAYMENT_METHOD);
            }
            $meta = json_decode(json_encode($checkout->meta ?? []), true) ?: [];
            $meta['payment_method'] = ['id' => $method['id'], 'type' => $method['type'], 'title' => $method['title']];
            $this->checkoutRepository->update($checkout->id, ['meta' => $meta]);
        }

        /** @var CreatePaymentOutput $res */
        $res = $this->useCaseBus->execute('wolf-events.start_checkout_payment', new StartCheckoutPaymentInput(
            checkout: $checkout,
            event: $event,
            method: $method,
        ));

        return CheckoutPaymentOutput::redirect($res->redirectUrl);
    }

    private function page(\stdClass $checkout, \stdClass $event): CheckoutPaymentOutput
    {
        $participants = $this->participantRepository->find(['checkout_id' => ['eq' => $checkout->id]]);
        $ticketIds = array_values(array_unique(array_map(fn ($p) => $p->ticket_id, $participants)));
        $tickets = [];
        foreach ($ticketIds === [] ? [] : $this->ticketRepository->find(['id' => ['in' => $ticketIds]]) as $ticket) {
            $tickets[$ticket->id] = $ticket;
        }

        return CheckoutPaymentOutput::page(
            status: $checkout->status,
            amount: (int) $checkout->amount,
            currency: 'EUR',
            reference: 'EVT-' . $checkout->id,
            event: [
                'id' => $event->id,
                'title' => $event->title,
                'event_start' => $event->event_start ?? null,
                'event_end' => $event->event_end ?? null,
            ],
            participants: array_map(fn ($p) => [
                'firstname' => $p->firstname,
                'lastname' => $p->lastname,
                'ticket' => $tickets[$p->ticket_id]->title ?? null,
            ], $participants),
            paymentMethods: PaymentMethods::forRegistration($event, time()),
        );
    }
}
