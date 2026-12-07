<?php

namespace App\Membership\UseCase;

use App\Core\Entity\EntityManager;
use App\Core\Entity\EntityRepositoryInterface;
use App\Core\UseCase\UseCaseInterface;
use App\Membership\Print\PresenceList;

/**
 * @implements UseCaseInterface<PrintPeriodInput, PrintPeriodOutput>
 */
final class PrintPeriodUseCase implements UseCaseInterface
{
    /**
     * Summary of PeriodRepository
     * @var EntityRepositoryInterface
     */
    private readonly EntityRepositoryInterface $periodRepository;

    /**
     * Summary of lessonRepository
     * @var EntityRepositoryInterface
     */
    private readonly EntityRepositoryInterface $lessonRepository;

    private readonly EntityRepositoryInterface $sessionRepository;

    /**
     * Summary of MemberRepository
     * @var EntityRepositoryInterface
     */
    private readonly EntityRepositoryInterface $memberRepository;
    private readonly EntityRepositoryInterface $contactRepository;
    private readonly EntityRepositoryInterface $subscriptionRepository;

    public function __construct(EntityManager $entityManager)
    {
        $this->periodRepository = $entityManager->getRepository('wolf-memberships.period');
        $this->lessonRepository = $entityManager->getRepository('wolf-memberships.lesson');
        $this->sessionRepository = $entityManager->getRepository('wolf-memberships.session');
        $this->memberRepository = $entityManager->getRepository('wolf-memberships.member');
        $this->contactRepository = $entityManager->getRepository('wolf-memberships.contact');
        $this->subscriptionRepository = $entityManager->getRepository('wolf-memberships.subscription');
        $this->occurrenceRepository = $entityManager->getRepository('wolf-memberships.lesson_occurrence');
        $this->attendanceRepository = $entityManager->getRepository('wolf-memberships.attendance');
    }

    private readonly EntityRepositoryInterface $occurrenceRepository;
    private readonly EntityRepositoryInterface $attendanceRepository;

    /**
     * The attendances already taken during the period, to fill the sheet
     *
     * @param \stdClass[] $lessons
     * @return array<int, array<int, array<string, bool>>> [lessonId][memberId][Y-m-d] => present
     */
    private function attendances(\stdClass $period, array $lessons): array
    {
        $lessonIds = array_map(fn ($lesson) => (int) $lesson->id, $lessons);
        if (empty($lessonIds)) {
            return [];
        }

        $occurrences = [];
        foreach ($this->occurrenceRepository->find([
            'lesson_id' => ['in' => $lessonIds],
        ]) as $occurrence) {
            if ($occurrence->date >= $period->start_date && $occurrence->date <= $period->end_date) {
                $occurrences[(int) $occurrence->id] = $occurrence;
            }
        }
        if (empty($occurrences)) {
            return [];
        }

        $attendances = [];
        foreach ($this->attendanceRepository->find([
            'occurrence_id' => ['in' => array_keys($occurrences)],
        ]) as $attendance) {
            $occurrence = $occurrences[(int) $attendance->occurrence_id];
            $attendances[(int) $occurrence->lesson_id][(int) $attendance->member_id][date('Y-m-d', $occurrence->date)] = (bool) $attendance->present;
        }
        return $attendances;
    }

    public function execute(object $input)
    {
        $periodId = $input->periodId;
        $period = $this->periodRepository->findById($periodId);
        $lessons = $this->lessonRepository->find([
            'campaign_id' => ['eq' => $period->campaign_id],
        ]);
        if ($input->lessonId !== null) {
            $lessons = array_values(array_filter($lessons, fn ($lesson) => (int) $lesson->id === $input->lessonId));
        }

        $sessions = $this->sessionRepository->find([
            'campaign_id' => ['eq' => $period->campaign_id],
        ]);
        if ($input->lessonId !== null) {
            $sessions = array_values(array_filter($sessions, fn ($session) => (int) $session->lesson_id === $input->lessonId));
        }

        $memberIds = array_unique(array_map(function ($session) {
            return $session->member_id;
        }, $sessions));

        $subscriptionIds = array_unique(array_map(function ($session) {
            return $session->subscription_id;
        }, $sessions));

        $members = array_reduce($this->memberRepository->find([
            'id' => [
                'in' => $memberIds
            ],
        ]), function ($carry, $member) {
            $carry[$member->id] = $member;
            return $carry;
        }, []);

        $contacts = $this->contactRepository->find([
            'subscription_id' => [
                'in' => $subscriptionIds
            ],
        ]);

        foreach ($contacts as $contact) {
            if (isset($members[$contact->subscription_id])) {
                $members[$contact->subscription_id]->phone = $contact->phone;
            }
        }

        $subscriptions = [];
        if (!empty($subscriptionIds)) {
            foreach ($this->subscriptionRepository->find([
                'id' => ['in' => array_values($subscriptionIds)],
            ]) as $subscription) {
                $subscriptions[$subscription->id] = $subscription;
            }
        }

        $membersByLessons = [];

        foreach ($lessons as $lesson) {
            $membersByLessons[$lesson->id] = array_map(function ($session) use ($members, $subscriptions) {
                $member = $members[$session->member_id] ?? null;
                if ($member === null) {
                    return null;
                }
                // Authorizations belong to the subscription, not the member
                $row = clone $member;
                $subscription = $subscriptions[$session->subscription_id] ?? null;
                $row->agree_exit = $subscription->agree_exit ?? null;
                $row->agree_image = $subscription->agree_image ?? null;
                return $row;
            }, array_filter($sessions, function ($session) use ($lesson) {
                return $session->lesson_id === $lesson->id;
            }));
        }

        foreach ($membersByLessons as $lessonId => $members) {
            if (empty($members)) {
                continue;
            }
            usort($members, function ($a, $b) {
                if ($a === null) return 1;
                if ($b === null) return -1;
                return strcmp($a->lastname . ' ' . $a->firstname, $b->lastname . ' ' . $b->firstname);
            });
            $membersByLessons[$lessonId] = $members;
        }

        $pdf = new PresenceList();
        $pdf->setPeriod($period);
        $pdf->setLessons($lessons);
        $pdf->setMembers($membersByLessons);
        $pdf->setAttendances($this->attendances($period, $lessons));

        $pdfContent = $pdf->render();
        return new PrintPeriodOutput($pdfContent, $this->generateFilename($period));
    }

    protected function generateFilename($period)
    {
        $filename = preg_replace('/[^a-zA-Z0-9_-]/', '_', $period->title);
        return $filename . '.pdf';
    }
}