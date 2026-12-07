<?php

namespace App\Test\Event\UseCase;

use App\Core\Entity\EntityManager;
use App\Core\Entity\EntityRepository;
use App\Core\Entity\EntityRepositoryInterface;
use App\Event\Entity\Repository\ParticipantRepository;
use App\Event\Entity\Repository\SessionRepository;
use App\Event\Print\ParticipantList;
use App\Event\UseCase\PrintParticipantsInput;
use App\Event\UseCase\PrintParticipantsUseCase;
use PHPUnit\Framework\TestCase;

class PrintParticipantsUseCaseTest extends TestCase
{
    public function testRendersAPdf(): void
    {
        $res = $this->useCase([(object) ['session_start' => 1798448400], (object) ['session_start' => 1798534800]])->execute(new PrintParticipantsInput(eventId: 5));

        $this->assertStringStartsWith('%PDF', base64_decode($res->pdf));
        $this->assertSame('Stage_d_t_2026.pdf', $res->filename);
    }

    public function testSessionHeadersAreTheDaysInParisTime(): void
    {
        $at = fn (string $utc) => (object) ['session_start' => (new \DateTimeImmutable($utc . ' UTC'))->getTimestamp()];

        $this->assertSame([
            ['day' => 'lun. 28/12', 'time' => null],
            ['day' => 'mar. 29/12', 'time' => '10:00'],
            ['day' => 'mar. 29/12', 'time' => '14:00'],
            // 23:30 UTC is already the next day in Paris.
            ['day' => 'jeu. 31/12', 'time' => null],
        ], PrintParticipantsUseCase::sessionHeaders([
            $at('2026-12-29 13:00'),
            $at('2026-12-28 08:00'),
            $at('2026-12-29 09:00'),
            $at('2026-12-30 23:30'),
        ]));
    }

    public function testCancelledParticipantsAreNotOnTheList(): void
    {
        $expected = PrintParticipantsUseCase::expectedParticipants([
            (object) ['id' => 1, 'status' => 'active'],
            (object) ['id' => 2, 'status' => 'cancelled'],
            // Registered before participants had a status.
            (object) ['id' => 3],
        ]);

        $this->assertSame([1, 3], array_map(fn ($p) => $p->id, $expected));
    }

    public function testPhoneIsReadFromThePhoneField(): void
    {
        $list = (new ParticipantList())->setPhoneFieldId(7);

        $this->assertSame('0600000000', $list->phoneOf((object) ['fields' => (object) ['7' => '0600000000']]));
        // Registrations older than the configurable fields.
        $this->assertSame('0611111111', $list->phoneOf((object) ['fields' => (object) ['telephone' => '0611111111']]));
        $this->assertSame('', $list->phoneOf((object) ['fields' => null]));

        // The payer's phone first: the one to call for a child.
        $list->setPayerPhones([12 => '+33700000000', 13 => null]);
        $this->assertSame('+33700000000', $list->phoneOf((object) ['checkout_id' => 12, 'fields' => (object) ['7' => '0600000000']]));
        $this->assertSame('0600000000', $list->phoneOf((object) ['checkout_id' => 13, 'fields' => (object) ['7' => '0600000000']]));
    }

    private function useCase(array $sessions): PrintParticipantsUseCase
    {
        $events = $this->createMock(EntityRepository::class);
        $events->method('findById')->willReturn((object) ['id' => 5, 'title' => 'Stage d\'été 2026']);
        $sessionRepository = $this->createMock(SessionRepository::class);
        $sessionRepository->method('findByEventId')->willReturn($sessions);
        $participants = $this->createMock(ParticipantRepository::class);
        $participants->method('findByEventId')->willReturn([
            (object) ['firstname' => 'Louis', 'lastname' => 'DURAND', 'fields' => (object) ['7' => '0600000000']],
            (object) ['firstname' => 'Hugo', 'lastname' => 'DURAND', 'fields' => null],
        ]);
        $fields = $this->createMock(EntityRepositoryInterface::class);
        $fields->method('find')->willReturn([(object) ['id' => 7, 'type' => 'phone']]);

        $checkouts = $this->createMock(EntityRepositoryInterface::class);
        $checkouts->method('find')->willReturn([(object) ['id' => 12, 'seller_phone' => '+33700000000']]);

        $entityManager = $this->createMock(EntityManager::class);
        $entityManager->method('getRepository')->willReturnMap([
            ['wolf-events.event', $events],
            ['wolf-events.session', $sessionRepository],
            ['wolf-events.participant', $participants],
            ['wolf-events.participant-field', $fields],
            ['wolf-events.checkout', $checkouts],
        ]);

        return new PrintParticipantsUseCase($entityManager);
    }
}
