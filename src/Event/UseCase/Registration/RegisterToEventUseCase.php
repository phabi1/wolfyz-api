<?php

namespace App\Event\UseCase\Registration;

use App\Core\UseCase\UseCaseBus;
use App\Core\UseCase\UseCaseInterface;
use App\Core\Entity\EntityManager;
use App\Core\Helper\PhoneHelper;
use App\Event\Entity\Repository\EventRepository;
use App\Event\Entity\Repository\TicketRepository;
use App\Event\Model\PaymentMethods;

class RegisterToEventUseCase implements UseCaseInterface
{
    public const ERROR_PAYMENT_METHOD = 'Invalid payment method';

    private $participantRepository;

    private $checkoutRepository;

    private UseCaseBus $useCaseBus;

    private EventRepository $eventRepository;

    private TicketRepository $ticketRepository;

    private PhoneHelper $phoneHelper;

    public function __construct(EntityManager $entityManager, UseCaseBus $useCaseBus, PhoneHelper $phoneHelper)
    {
        $this->phoneHelper = $phoneHelper;

        $this->participantRepository = $entityManager->getRepository('wolf-events.participant');
        $this->checkoutRepository = $entityManager->getRepository('wolf-events.checkout');
        $eventRepository = $entityManager->getRepository('wolf-events.event');
        if (!($eventRepository instanceof EventRepository)) {
            throw new \Exception("Event repository must be instance of EventRepository");
        }
        $this->eventRepository = $eventRepository;
        $ticketRepository = $entityManager->getRepository('wolf-events.ticket');
        if (!($ticketRepository instanceof TicketRepository)) {
            throw new \Exception("Ticket repository must be instance of TicketRepository");
        }
        $this->ticketRepository = $ticketRepository;

        $this->useCaseBus = $useCaseBus;
    }

    public function execute(array $params = [])
    {
        $event = $this->eventRepository->findById($params['event_id']);
        if (!$event) {
            throw new \Exception("Event not found");
        }

        $tickets = $this->ticketRepository->findByEventId($event->id);
        $ticketsById = [];
        foreach ($tickets as $ticket) {
            $ticketsById[$ticket->id] = $ticket;
        }
        $amount = $this->calculateAmount($params['participants'], $ticketsById);

        // Checked before anything is saved. Events without configured
        // methods (created before they existed) keep the previous behaviour.
        $methods = PaymentMethods::of($event);
        $method = null;
        if ($amount > 0 && $methods !== []) {
            $method = PaymentMethods::choose($event, $params['payment_method'] ?? null);
            if ($method === null) {
                throw new \InvalidArgumentException(self::ERROR_PAYMENT_METHOD);
            }
        }

        // Authorizes the payment page of the registration on the website.
        $token = bin2hex(random_bytes(16));
        $checkoutData = [
            'event_id' => $event->id,
            'token' => $token,
            'seller_firstname' => $params['contact']['firstname'],
            'seller_lastname' => $params['contact']['lastname'],
            'seller_email' => $params['contact']['email'],
            'seller_phone' => $this->phoneHelper->sanitize($params['contact']['phone'] ?? null),
            'user_id' => $params['user_id'] ?? null,
            'amount' => $amount,
            'meta' => $method === null ? [] : [
                'payment_method' => ['id' => $method['id'], 'type' => $method['type'], 'title' => $method['title']],
            ],
        ];

        try {
            $checkout = $this->checkoutRepository->insert($checkoutData);

            $ticketUpdates = [];

            foreach ($params['participants'] as $participant) {
                $data = [
                    'firstname' => $participant['firstname'],
                    'lastname' => $participant['lastname'],
                    'fields' => $participant['fields'] ?? [],
                    'event_id' => $event->id,
                    'ticket_id' => $participant['ticket_id'] ?? null,
                    'checkout_id' => $checkout->id,
                ];

                $this->participantRepository->insert($data);
                if (isset($data['ticket_id'])) {
                    if (!in_array($data['ticket_id'], $ticketUpdates)) {
                        $ticketUpdates[] = $data['ticket_id'];
                    }
                }
            }

            $this->eventRepository->updateParticipantCount($event->id);

            foreach ($ticketUpdates as $ticketId) {
                $this->ticketRepository->updateParticipantCount($ticketId);
            }

            // Nothing to pay: the registration is complete.
            if ($amount === 0) {
                $this->useCaseBus->execute('wolf-events.paid_checkout', ['id' => $checkout->id]);
                return ['success' => true, 'payment_url' => null];
            }

            $response = $this->useCaseBus->execute('wolf-events.start_checkout_payment', [
                'checkout' => $checkout,
                'event' => $event,
                'method' => $method,
                'payment_type' => $params['payment_type'] ?? null,
            ]);

            return [
                'success' => true,
                'payment_url' => $response['redirect_url'] ?? null,
                // To pay later from the payment page of the website (e.g.
                // payment page left before paying).
                'checkout_id' => (int) $checkout->id,
                'token' => $token,
            ];
       } catch (\Exception $e) {
            throw new \Exception("Error during registration: " . $e->getMessage());
        }
    }

    private function calculateAmount(array $participants, array $tickets): int
    {
        $amount = 0;
        foreach ($participants as $participant) {
            if (isset($participant['ticket_id'])) {
                $ticketId = $participant['ticket_id'];
                if (isset($tickets[$ticketId])) {
                    $amount += $tickets[$ticketId]->amount;
                }
            }
        }
        return $amount;
    }
}