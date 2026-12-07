<?php

namespace App\Event\UseCase;

use App\Core\Entity\EntityManager;
use App\Core\Entity\Repositories;
use App\Core\Entity\EntityRepositoryInterface;
use App\Core\Entity\Exception\EntityNotFoundException;
use App\Core\UseCase\UseCaseInterface;
use App\Event\Entity\Repository\ParticipantRepositoryInterface;
use App\Event\Model\ParticipantStatus;
use App\Event\Print\ParticipantList;
use App\Event\Entity\Repository\SessionRepository;

/**
 * @implements UseCaseInterface<PrintParticipantsInput, PrintParticipantsOutput>
 */
final class PrintParticipantsUseCase implements UseCaseInterface
{
    private readonly EntityRepositoryInterface $eventRepository;

    /**
     * Summary of SessionRepository
     * @var SessionRepository
     */
    private readonly SessionRepository $sessionRepository;

    /**
     * Summary of participantRepository
     * @var ParticipantRepositoryInterface
     */
    private readonly ParticipantRepositoryInterface $participantRepository;

    private readonly EntityRepositoryInterface $participantFieldRepository;

    private readonly EntityRepositoryInterface $checkoutRepository;

    public function __construct(EntityManager $entityManager)
    {
        $this->eventRepository = $entityManager->getRepository('wolf-events.event');
        $this->participantRepository = Repositories::expect($entityManager->getRepository('wolf-events.participant'), ParticipantRepositoryInterface::class);
        $this->sessionRepository = Repositories::expect($entityManager->getRepository('wolf-events.session'), SessionRepository::class);
        $this->participantFieldRepository = $entityManager->getRepository('wolf-events.participant-field');
        $this->checkoutRepository = $entityManager->getRepository('wolf-events.checkout');
    }

    public function execute(object $input)
    {
        $eventId = $input->eventId;

        $event = $this->eventRepository->findById($eventId);
        if (!$event) {
            throw new EntityNotFoundException('wolf-events.event', 'Event not found');
        }
        $sessions = $this->sessionRepository->findByEventId($eventId);

        // One column per session (day) to tick, at least one.
        $sessionHeaders = self::sessionHeaders($sessions);

        $phoneFieldId = null;
        foreach ($this->participantFieldRepository->find(['event_id' => ['eq' => $eventId]]) as $field) {
            if ($field->type === 'phone') {
                $phoneFieldId = $field->id;
                break;
            }
        }

        $payerPhones = [];
        foreach ($this->checkoutRepository->find(['event_id' => ['eq' => $eventId]]) as $checkout) {
            $payerPhones[$checkout->id] = $checkout->seller_phone ?? null;
        }

        $participants = self::expectedParticipants($this->participantRepository->findByEventId($eventId));

        usort($participants, function ($a, $b) {
            return strcmp($a->firstname . ' ' . $a->lastname, $b->firstname . ' ' . $b->lastname);
        });

        $pdf = new ParticipantList();
        $pdf->setParticipants($participants);
        $pdf->setSessions($sessionHeaders);
        $pdf->setTitle($event->title);
        $pdf->setPhoneFieldId($phoneFieldId);
        $pdf->setPayerPhones($payerPhones);
        
        $pdfContent = $pdf->render();
        return new PrintParticipantsOutput(
            pdf: base64_encode($pdfContent),
            filename: $this->generateFilename($event),
        );
    }

    /** Time zone of the club: the dates are stored in UTC. */
    const TIMEZONE = 'Europe/Paris';

    const WEEKDAYS = ['dim.', 'lun.', 'mar.', 'mer.', 'jeu.', 'ven.', 'sam.'];

    /**
     * Column header of each session, in date order: "lun. 28/12", and the
     * start time when several sessions are the same day.
     *
     * @return array<int, array{day: string, time: ?string}>
     */
    public static function sessionHeaders(array $sessions): array
    {
        $timezone = new \DateTimeZone(self::TIMEZONE);
        $starts = [];
        foreach ($sessions as $session) {
            $start = $session->session_start;
            $starts[] = (new \DateTimeImmutable(is_numeric($start) ? '@' . $start : (string) $start))
                ->setTimezone($timezone);
        }
        usort($starts, fn ($a, $b) => $a <=> $b);

        $perDay = array_count_values(array_map(fn ($d) => $d->format('Y-m-d'), $starts));

        return array_map(fn (\DateTimeImmutable $d) => [
            'day' => self::WEEKDAYS[(int) $d->format('w')] . ' ' . $d->format('d/m'),
            'time' => $perDay[$d->format('Y-m-d')] > 1 ? $d->format('H:i') : null,
        ], $starts);
    }

    protected function generateFilename($event)
    {
        $filename = trim(preg_replace('/[^a-zA-Z0-9_-]+/', '_', $event->title), '_');
        return $filename . '.pdf';
    }

    /**
     * Participants expected at the event: cancelled ones are left out.
     *
     * @param \stdClass[] $participants
     * @return list<\stdClass>
     */
    public static function expectedParticipants(array $participants): array
    {
        return array_values(array_filter(
            $participants,
            fn ($participant) => ($participant->status ?? ParticipantStatus::ACTIVE) !== ParticipantStatus::CANCELLED,
        ));
    }
}
