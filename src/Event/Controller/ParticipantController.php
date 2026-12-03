<?php

namespace App\Event\Controller;

use App\Core\Mvc\Controller\EntityController;
use Symfony\Component\HttpFoundation\Request;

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

        return $this->useCaseBus('wolf-events.import_participants', [
            'event_id' => (int) $request->attributes->get('event_id'),
            'rows' => $payload['rows'] ?? [],
            'dry_run' => (bool) ($payload['dry_run'] ?? false),
        ]);
    }

    public function printAction(Request $request)
    {
        $eventId = (int) $request->attributes->get('event_id');
        $res = $this->getService('use-case-bus')->execute('wolf-events.print_participants', ['eventId' => $eventId, 'days' => 5]);
        header('Content-Type: application/pdf');
        header('Content-Disposition: attachment;filename="' . $res['filename'] . '"');

        echo base64_decode($res['pdf']);
        exit;
    }
}