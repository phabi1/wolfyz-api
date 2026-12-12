<?php

namespace App\Membership\Controller;

use App\Core\UseCase\UseCaseBus;
use App\Membership\UseCase\ImportSubscriptionsInput;
use App\Membership\UseCase\Subscription\ExportSubscriptionsInput;
use App\Membership\UseCase\Subscription\ExportSubscriptionsOutput;
use App\Membership\UseCase\Subscription\ExportSubscriptionsUseCase;
use App\Membership\UseCase\Subscription\TakeLicenseInput;
use App\Membership\UseCase\SyncSubscriptionsInput;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\ResponseHeaderBag;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;

class SubscriptionController extends AbstractCampaignController
{

    protected $entityName = 'wolf-memberships.subscription';

    protected function buildEntityService()
    {
        return $this->getService('wolf-memberships.entity.service.subscription');
    }

    /**
     * A subscription is sent without its campaign: the caller asked for it
     * by the campaign and already has it.
     *
     * @param object $entity
     * @return array<string, mixed>
     */
    protected function serializeItem($entity)
    {
        $data = parent::serializeItem($entity);
        unset($data['campaign']);
        return $data;
    }

    public function importAction($request)
    {
        $campaignId = $request->attributes->get('campaign_id');
        if (!$campaignId) {
            return new JsonResponse(['error' => 'campaign_id_required', 'message' => 'Campaign ID parameter is required'], 400);
        }
        $files = $request->files->all();

        if (empty($files['file'])) {
            return new JsonResponse(['error' => 'file_not_provided', 'message' => 'No file provided for import'], 400);
        }

        $filepath = APP_DIR . '/uploads/' . uniqid() . '.csv';
        if (!is_dir(APP_DIR . '/uploads/')) {
            mkdir(APP_DIR . '/uploads/', 0777, true);
        }
        if (!move_uploaded_file($_FILES['file']['tmp_name'], $filepath)) {
            return new JsonResponse(['error' => 'file_upload_failed', 'message' => 'Failed to upload the file'], 500);
        }

        $log = $this->useCaseBus('wolf-memberships.import_subscriptions', new ImportSubscriptionsInput(
            campaignId: (int) $campaignId,
            file: $filepath,
        ));

        return [
            'success' => true,
            'log' => $this->serialize($log)
        ];
    }

    public function exportAction(Request $request)
    {
        $campaignId = $request->attributes->get('campaign_id');
        if (!$campaignId) {
            return new JsonResponse(['error' => 'campaign_id_required', 'message' => 'Campaign ID parameter is required'], 400);
        }

        $ids = $request->query->has('ids') ? explode(',', (string) $request->query->get('ids')) : [];

        /** @var ExportSubscriptionsOutput $res */
        $res = $this->useCaseBus('wolf-memberships.export_subscriptions', new ExportSubscriptionsInput(
            campaignId: (int) $campaignId,
            filters: $request->query->all('filters'),
            reverse: (bool) $request->query->get('reverse'),
            ids: array_map('intval', $ids),
            format: (string) $request->query->get('format', ExportSubscriptionsUseCase::FORMAT_XLSX),
        ));

        $contentType = match ($res->format) {
            'csv' => 'text/csv',
            'xlsx' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        };

        $response = new BinaryFileResponse($res->fileUrl, 200, ['Content-Type' => $contentType], false);
        $response->setContentDisposition(ResponseHeaderBag::DISPOSITION_ATTACHMENT, 'subscriptions_export.' . $res->format);
        $response->deleteFileAfterSend();

        return $response;
    }

    public function syncAction(Request $request)
    {
        $campaignId = $request->attributes->get('campaign_id');
        if (!$campaignId) {
            return new JsonResponse(['error' => 'campaign_id_required', 'message' => 'Campaign ID parameter is required'], 400);
        }

        $files = $request->files->all();

        if (empty($files['file'])) {
            return new JsonResponse(['error' => 'file_not_provided', 'message' => 'No file provided for sync'], 400);
        }

        $filepath = APP_DIR . '/uploads/' . uniqid() . '.csv';
        if (!is_dir(APP_DIR . '/uploads/')) {
            mkdir(APP_DIR . '/uploads/', 0777, true);
        }
        if (!move_uploaded_file($_FILES['file']['tmp_name'], $filepath)) {
            return new JsonResponse(['error' => 'file_upload_failed', 'message' => 'Failed to upload the file'], 500);
        }

        $log = $this->useCaseBus('wolf-memberships.sync_subscriptions', new SyncSubscriptionsInput(
            campaignId: (int) $campaignId,
            file: $filepath,
        ));

        return [
            'success' => true,
            'log' => $this->serialize($log)
        ];
    }

    public function licenseTakenAction(Request $request)
    {
        $campaignId = $request->attributes->get('campaign_id');
        if (!$campaignId) {
            return new JsonResponse(['error' => 'campaign_id_required', 'message' => 'Campaign ID parameter is required'], 400);
        }

        $body = $request->getPayload()->all();

        $takenAt = $body['taken_at'] ?? null;
        if ($takenAt !== null && !is_int($takenAt)) {
            return new JsonResponse(['error' => 'invalid_taken_at', 'message' => 'taken_at must be a timestamp or null'], 400);
        }

        return $this->serialize($this->useCaseBus('wolf-memberships.take_license', new TakeLicenseInput(
            campaignId: (int) $campaignId,
            ids: array_map('intval', array_values((array) ($body['ids'] ?? []))),
            reverse: (bool) ($body['reverse'] ?? false),
            takenAt: $takenAt,
        )));
    }

    public function countByGenderAction(Request $request)
    {
        $campaignId = $request->attributes->get('campaign_id');
        if (!$campaignId) {
            return new JsonResponse(['error' => 'campaign_id_required', 'message' => 'Campaign ID parameter is required'], 400);
        }

        $repository = $this->getService('entity.manager')->getRepository('wolf-memberships.subscription');
        $countByGender = $repository->countByGender($campaignId);

        return new JsonResponse($countByGender);
    }

    public function countByAgeAction(Request $request)
    {
        $campaignId = $request->attributes->get('campaign_id');
        if (!$campaignId) {
            return new JsonResponse(['error' => 'campaign_id_required', 'message' => 'Campaign ID parameter is required'], 400);
        }

        $entityManager = $this->getService('entity.manager');
        $campaign = $entityManager->getRepository('wolf-memberships.campaign')->findById($campaignId);
        if (!$campaign) {
            return new JsonResponse(['error' => 'campaign_not_found', 'message' => 'Campaign not found'], 404);
        }

        // Ages are computed at the start of the campaign (season), or today without a start date
        $referenceDate = $campaign->start_date
            ? (new \DateTimeImmutable())->setTimestamp((int) $campaign->start_date)
            : new \DateTimeImmutable();

        $result = $entityManager->getRepository('wolf-memberships.subscription')->countByAge($campaignId, $referenceDate);

        return new JsonResponse([
            'reference_date' => $referenceDate->format('Y-m-d'),
            'ages' => (object) $result['ages'],
            'unknown' => $result['unknown'],
        ]);
    }

    public function countByLicenseTypeAction(Request $request)
    {
        $campaignId = $request->attributes->get('campaign_id');
        if (!$campaignId) {
            return new JsonResponse(['error' => 'campaign_id_required', 'message' => 'Campaign ID parameter is required'], 400);
        }

        $licenseTypes = $request->query->all('license_types');

        $repository = $this->getService('entity.manager')->getRepository('wolf-memberships.subscription');
        $countByLicenseType = $repository->countByLicenseType($campaignId, $licenseTypes);

        return new JsonResponse($countByLicenseType);
    }
}