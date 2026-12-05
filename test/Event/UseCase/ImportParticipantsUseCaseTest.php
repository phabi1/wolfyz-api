<?php

namespace App\Test\Event\UseCase;

use App\Core\Entity\EntityManager;
use App\Core\Entity\EntityRepositoryInterface;
use App\Core\Helper\NameHelper;
use App\Core\Helper\PhoneHelper;
use App\Event\Entity\Repository\EventRepository;
use App\Event\Entity\Repository\ParticipantRepository;
use App\Event\Entity\Repository\TicketRepository;
use App\Event\UseCase\ImportParticipantsInput;
use App\Event\UseCase\ImportParticipantsUseCase;
use PHPUnit\Framework\TestCase;

class ImportParticipantsUseCaseTest extends TestCase
{
    private array $checkouts = [];
    private array $participants = [];

    public function testRowsOfAnOrderShareOneCheckout(): void
    {
        $res = $this->useCase()->execute(new ImportParticipantsInput(eventId: 5, rows: [
            $this->row('LINA ', 'Martin', 1, ['reference' => '100000001', 'paid_at' => 1764707820]),
            $this->row('Emma', 'Martin', 2, ['reference' => '100000001']),
            $this->row(' jean  MARIE ', 'de Lucca', 2, ['reference' => '100000003', 'status' => 'pending']),
        ]));

        $this->assertSame(3, $res['created']);
        $this->assertCount(2, $this->checkouts);
        $this->assertSame(7500, $this->checkouts[0]['amount']);
        $this->assertSame('paid', $this->checkouts[0]['status']);
        $this->assertSame(1764707820, $this->checkouts[0]['payed_at']);
        $this->assertSame('Sarah', $this->checkouts[0]['seller_firstname']);
        $this->assertSame(['source' => 'import', 'reference' => '100000001'], $this->checkouts[0]['meta']);
        $this->assertSame('pending', $this->checkouts[1]['status']);
        $this->assertNull($this->checkouts[1]['payed_at']);
        $this->assertSame([100, 100, 101], array_column($this->participants, 'checkout_id'));
        $this->assertSame(['Lina', 'MARTIN'], [$this->participants[0]['firstname'], $this->participants[0]['lastname']]);
        $this->assertSame(['Jean Marie', 'DE LUCCA'], [$this->participants[2]['firstname'], $this->participants[2]['lastname']]);
        $this->assertSame('MARTIN', $this->checkouts[0]['seller_lastname']);
        $this->assertSame('+33600000000', $this->checkouts[0]['seller_phone']);
        $this->assertSame(['3' => '0600000000'], $this->participants[0]['fields']);
    }

    public function testExistingAndRepeatedParticipantsAreSkipped(): void
    {
        $res = $this->useCase()->execute(new ImportParticipantsInput(eventId: 5, rows: [
            $this->row(' MAELLE ', 'petit', 1),
            $this->row('Louis', 'Durand', 1),
            $this->row('louis', 'DURAND ', 1),
            $this->row('', 'Durand', 1),
            $this->row('Hugo', 'Durand', 99),
        ]));

        $this->assertSame(['duplicate', 'created', 'duplicate', 'error', 'error'], array_column($res['rows'], 'status'));
        $this->assertSame([1, 2, 2], [$res['created'], $res['duplicates'], $res['errors']]);
        $this->assertCount(1, $this->participants);
    }

    public function testDryRunSavesNothing(): void
    {
        $res = $this->useCase()->execute(new ImportParticipantsInput(eventId: 5, dryRun: true, rows: [
            $this->row('Louis', 'Durand', 1),
        ]));

        $this->assertSame(1, $res['created']);
        $this->assertSame([], $this->checkouts);
        $this->assertSame([], $this->participants);
    }

    private function row(string $firstname, string $lastname, int $ticketId, array $extra = []): array
    {
        return $extra + [
            'firstname' => $firstname,
            'lastname' => $lastname,
            'ticket_id' => $ticketId,
            'fields' => ['3' => '0600000000'],
            'payer' => ['firstname' => 'Sarah', 'lastname' => 'Martin', 'email' => 'payer@example.test', 'phone' => ' +33 6 00 00  00 00 '],
        ];
    }

    private function useCase(): ImportParticipantsUseCase
    {
        $events = $this->createMock(EventRepository::class);
        $events->method('findById')->willReturn((object) ['id' => 5]);
        $tickets = $this->createMock(TicketRepository::class);
        $tickets->method('findByEventId')->willReturn([
            (object) ['id' => 1, 'amount' => 2500],
            (object) ['id' => 2, 'amount' => 5000],
        ]);

        $participants = $this->createMock(ParticipantRepository::class);
        $participants->method('findByEventId')->willReturn([
            (object) ['firstname' => 'Maëlle', 'lastname' => 'PETIT'],
        ]);
        $participants->method('insert')->willReturnCallback(function (array $data) {
            $this->participants[] = $data;
            return (object) ($data + ['id' => count($this->participants)]);
        });

        $checkouts = $this->createMock(EntityRepositoryInterface::class);
        $checkouts->method('insert')->willReturnCallback(function (array $data) {
            $this->checkouts[] = $data;
            return (object) ($data + ['id' => 99 + count($this->checkouts)]);
        });

        $entityManager = $this->createMock(EntityManager::class);
        $entityManager->method('getRepository')->willReturnMap([
            ['wolf-events.participant', $participants],
            ['wolf-events.checkout', $checkouts],
            ['wolf-events.event', $events],
            ['wolf-events.ticket', $tickets],
        ]);

        return new ImportParticipantsUseCase($entityManager, new NameHelper(), new PhoneHelper());
    }
}
