<?php

namespace App\Event\Controller;

use App\Core\Mvc\Controller\EntityController;
use App\Event\UseCase\ImportParticipantsInput;
use App\Event\UseCase\PrintParticipantsInput;
use App\Event\UseCase\PrintParticipantsOutput;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;

class ParticipantController extends EntityController
{
    protected $entityName = 'wolf-events.participant';
    
    protected function buildFilters($request)
    {
        $filters = parent::buildFilters($request);
        if ($request->attributes->get('event_id')) {
            $filters['event_id'] = ['eq' => (int) $request->attributes->get('event_id')];
        }
        return $filters;
    }

    protected function prepareDataFromRequest(array $data, Request $request)
    {
        $prepared = parent::prepareDataFromRequest($data, $request);
        $prepared['event_id'] = (int) $request->attributes->get('event_id');
        return $prepared;
    }

    /**
     * Body: {"rows": [...], "dry_run": bool}, see ImportParticipantsUseCase.
     */
    public function importAction(Request $request)
    {
        $payload = $request->getPayload()->all();

        $rows = $payload['rows'] ?? [];
        if (!is_array($rows)) {
            throw new \InvalidArgumentException("rows must be a list");
        }

        return $this->serialize($this->useCaseBus('wolf-events.import_participants', new ImportParticipantsInput(
            eventId: (int) $request->attributes->get('event_id'),
            rows: $rows,
            dryRun: (bool) ($payload['dry_run'] ?? false),
        )));
    }

    /**
     * Attendance list of the event, as a PDF: one line per participant, one
     * column per session to tick.
     */
    public function printAction(Request $request)
    {
        $eventId = (int) $request->attributes->get('event_id');
        /** @var PrintParticipantsOutput $res */
        $res = $this->useCaseBus('wolf-events.print_participants', new PrintParticipantsInput(eventId: $eventId));

        $pdf = base64_decode($res->pdf);
        $response = new Response($pdf);
        $response->headers->set('Content-Type', 'application/pdf');
        $response->headers->set('Content-Disposition', 'attachment; filename="' . $res->filename . '"');
        $response->headers->set('Content-Length', (string) strlen($pdf));
        $response->headers->set('Cache-Control', 'no-cache, no-store, must-revalidate');
        $response->headers->set('Access-Control-Expose-Headers', 'Content-Disposition');
        return $response;
    }
}