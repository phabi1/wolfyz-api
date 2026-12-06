<?php

namespace App\Event\UseCase;

use App\Event\Entity\Repository\ParticipantRepositoryInterface;
use App\Core\Entity\Repositories;
use App\Core\Entity\EntityRepositoryInterface;
use App\Core\Entity\EntityManager;
use App\Core\Helper\NameHelper;
use App\Core\Helper\PhoneHelper;
use App\Core\UseCase\UseCaseInterface;
use App\Event\Entity\Repository\EventRepository;
use App\Event\Entity\Repository\TicketRepository;
use App\Event\Model\CheckoutStatus;

/**
 * Imports participants of an event from rows already mapped by the club app
 * (e.g. a HelloAsso export).
 *
 * Input (ImportParticipantsInput): eventId, dryRun (when true nothing is
 * saved, the report says what would be done) and rows, a list of [
 *     'reference' => ?string, rows with the same reference share one checkout,
 *     'firstname' => string,
 *     'lastname' => string,
 *     'ticket_id' => int,
 *     'fields' => array, values keyed by participant field id,
 *     'status' => 'paid'|'pending' (default paid),
 *     'paid_at' => ?int timestamp,
 *     'payer' => ['firstname' => ?string, 'lastname' => ?string, 'email' => ?string, 'phone' => ?string],
 *   ]
 *
 * A participant already registered to the event (same first and last name,
 * case and accents ignored) or present twice in the file is skipped.
 *
 * @implements UseCaseInterface<ImportParticipantsInput, ImportParticipantsOutput>
 */
final class ImportParticipantsUseCase implements UseCaseInterface
{
    public const STATUS_CREATED = 'created';
    public const STATUS_DUPLICATE = 'duplicate';
    public const STATUS_ERROR = 'error';

    private readonly EventRepository $eventRepository;
    private readonly TicketRepository $ticketRepository;
    private readonly ParticipantRepositoryInterface $participantRepository;
    private readonly EntityRepositoryInterface $checkoutRepository;

    public function __construct(EntityManager $entityManager, private readonly NameHelper $nameHelper, private readonly PhoneHelper $phoneHelper)
    {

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

        $this->participantRepository = Repositories::expect($entityManager->getRepository('wolf-events.participant'), ParticipantRepositoryInterface::class);
        $this->checkoutRepository = $entityManager->getRepository('wolf-events.checkout');
    }

    public function execute(object $input)
    {
        $eventId = $input->eventId;
        $event = $this->eventRepository->findById($eventId);
        if (!$event) {
            throw new \InvalidArgumentException("Event not found");
        }

        $rows = $input->rows;
        $dryRun = $input->dryRun;

        $tickets = [];
        foreach ($this->ticketRepository->findByEventId($eventId) as $ticket) {
            $tickets[(int) $ticket->id] = $ticket;
        }

        $known = [];
        foreach ($this->participantRepository->findByEventId($eventId) as $participant) {
            $known[self::key($participant->firstname, $participant->lastname)] = true;
        }

        $report = [];
        // Rows to create, grouped by checkout.
        $groups = [];

        foreach (array_values($rows) as $index => $row) {
            $firstname = $this->formatFirstname($row['firstname'] ?? '');
            $lastname = $this->formatLastname($row['lastname'] ?? '');
            $ticketId = (int) ($row['ticket_id'] ?? 0);

            if ($firstname === '' || $lastname === '') {
                $report[] = ['index' => $index, 'status' => self::STATUS_ERROR, 'message' => 'missing_name'];
                continue;
            }
            if (!isset($tickets[$ticketId])) {
                $report[] = ['index' => $index, 'status' => self::STATUS_ERROR, 'message' => 'unknown_ticket'];
                continue;
            }

            $key = self::key($firstname, $lastname);
            if (isset($known[$key])) {
                $report[] = ['index' => $index, 'status' => self::STATUS_DUPLICATE];
                continue;
            }
            $known[$key] = true;

            $reference = trim((string) ($row['reference'] ?? ''));
            $groupKey = $reference !== '' ? 'ref:' . $reference : 'row:' . $index;
            $groups[$groupKey][] = [
                'index' => $index,
                'reference' => $reference,
                'firstname' => $firstname,
                'lastname' => $lastname,
                'ticket_id' => $ticketId,
                'fields' => is_array($row['fields'] ?? null) ? $row['fields'] : [],
                'status' => ($row['status'] ?? CheckoutStatus::PAID) === CheckoutStatus::PENDING
                    ? CheckoutStatus::PENDING
                    : CheckoutStatus::PAID,
                'paid_at' => isset($row['paid_at']) && is_numeric($row['paid_at']) ? (int) $row['paid_at'] : null,
                'payer' => is_array($row['payer'] ?? null) ? $row['payer'] : [],
            ];
            $report[] = ['index' => $index, 'status' => self::STATUS_CREATED];
        }

        if (!$dryRun) {
            foreach ($groups as $participants) {
                $this->createCheckout($eventId, $participants, $tickets);
            }
            if ($groups !== []) {
                $this->eventRepository->updateParticipantCount($eventId);
                $ticketIds = [];
                foreach ($groups as $participants) {
                    foreach ($participants as $participant) {
                        $ticketIds[$participant['ticket_id']] = true;
                    }
                }
                foreach (array_keys($ticketIds) as $ticketId) {
                    $this->ticketRepository->updateParticipantCount($ticketId);
                }
            }
        }

        $counts = array_count_values(array_column($report, 'status'));

        return new ImportParticipantsOutput(
            dryRun: $dryRun,
            created: $counts[self::STATUS_CREATED] ?? 0,
            duplicates: $counts[self::STATUS_DUPLICATE] ?? 0,
            errors: $counts[self::STATUS_ERROR] ?? 0,
            rows: $report,
        );
    }

    private function createCheckout(int $eventId, array $participants, array $tickets): void
    {
        $first = $participants[0];
        $payer = $first['payer'];
        $amount = 0;
        foreach ($participants as $participant) {
            $amount += (int) $tickets[$participant['ticket_id']]->amount;
        }

        $paid = $first['status'] === CheckoutStatus::PAID;
        $meta = ['source' => 'import'];
        if ($first['reference'] !== '') {
            $meta['reference'] = $first['reference'];
        }

        $checkout = $this->checkoutRepository->insert([
            'event_id' => $eventId,
            'amount' => $amount,
            'seller_firstname' => $this->formatFirstname($payer['firstname'] ?? '') ?: $first['firstname'],
            'seller_lastname' => $this->formatLastname($payer['lastname'] ?? '') ?: $first['lastname'],
            'seller_email' => trim((string) ($payer['email'] ?? '')),
            'seller_phone' => $this->phoneHelper->sanitize(isset($payer['phone']) ? (string) $payer['phone'] : null),
            'status' => $first['status'],
            'payed_at' => $paid ? ($first['paid_at'] ?? time()) : null,
            'meta' => $meta,
        ]);

        foreach ($participants as $participant) {
            $this->participantRepository->insert([
                'event_id' => $eventId,
                'ticket_id' => $participant['ticket_id'],
                'checkout_id' => $checkout->id,
                'firstname' => $participant['firstname'],
                'lastname' => $participant['lastname'],
                'fields' => $participant['fields'],
            ]);
        }
    }

    /** "jean  marie " becomes "Jean Marie". */
    private function formatFirstname($value): string
    {
        $value = trim(preg_replace('/\s+/u', ' ', (string) $value));
        return $value === '' ? '' : $this->nameHelper->firstname($value);
    }

    /** "de  lucca " becomes "DE LUCCA". */
    private function formatLastname($value): string
    {
        $value = trim(preg_replace('/\s+/u', ' ', (string) $value));
        return $value === '' ? '' : $this->nameHelper->lastname($value);
    }

    /**
     * Identity of a participant within an event: names without case, accents
     * and extra spaces.
     */
    public static function key(?string $firstname, ?string $lastname): string
    {
        $normalize = function (?string $value): string {
            // No intl extension on every host: accents removed by hand.
            $value = mb_strtolower(trim((string) $value));
            $value = strtr($value, [
                'à' => 'a', 'á' => 'a', 'â' => 'a', 'ã' => 'a', 'ä' => 'a', 'å' => 'a', 'æ' => 'ae',
                'ç' => 'c', 'è' => 'e', 'é' => 'e', 'ê' => 'e', 'ë' => 'e',
                'ì' => 'i', 'í' => 'i', 'î' => 'i', 'ï' => 'i', 'ñ' => 'n',
                'ò' => 'o', 'ó' => 'o', 'ô' => 'o', 'õ' => 'o', 'ö' => 'o', 'ø' => 'o', 'œ' => 'oe',
                'ù' => 'u', 'ú' => 'u', 'û' => 'u', 'ü' => 'u', 'ý' => 'y', 'ÿ' => 'y',
            ]);
            $value = preg_replace('/[^a-z0-9]+/u', ' ', $value);
            return trim(preg_replace('/\s+/', ' ', $value));
        };

        return $normalize($firstname) . '|' . $normalize($lastname);
    }
}
