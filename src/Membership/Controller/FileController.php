<?php

namespace App\Membership\Controller;

use App\Core\Mvc\Controller\ApiController;
use App\File\Presign\PresignedUrlService;
use App\Membership\SubscriptionFile;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;

class FileController extends ApiController
{
    /**
     * Body: file (name), mime_type, campaign_id and type (medical_certificate,
     * identity_photo, medical_form or health_questionnaire): key
     * "<campaign id>/<type>/<random>-<name>". Without campaign_id and type
     * (clients not updated yet): "membership/<random>/<name>".
     */
    public function uploadAction(Request $request)
    {
        $payload = $request->getPayload()->all();

        if (empty($payload['file'])) {
            return new JsonResponse(['message' => 'No file URL uploaded'], 400);
        }

        if (empty($payload['mime_type'])) {
            return new JsonResponse(['message' => 'MIME type is required'], 400);
        }

        /**
         * @var PresignedUrlService
         */
        $presignedUrlService = $this->getService('file.presigned-url');
        $campaignId = $payload['campaign_id'] ?? null;
        $type = $payload['type'] ?? null;
        if ($campaignId !== null || $type !== null) {
            if (!is_scalar($campaignId) || !ctype_digit((string) $campaignId)) {
                return new JsonResponse(['message' => 'campaign_id must be the id of a campaign'], 400);
            }
            if (SubscriptionFile::normalizeType(is_string($type) ? $type : null) === null) {
                return new JsonResponse(['message' => 'type must be one of ' . implode(', ', SubscriptionFile::TYPES)], 400);
            }
            $path = SubscriptionFile::key($presignedUrlService, (int) $campaignId, $type, (string) $payload['file']);
        } else {
            $path = $presignedUrlService->newKey('membership', (string) $payload['file']);
        }
        $uri = $presignedUrlService->upload($path, $payload['mime_type']);
        return [
            'success' => true,
            'url' => $uri,
            'path' => $path,
        ];
    }

    public function removeAction(Request $request)
    {
        $payload = $request->getPayload()->all();
        $file = $payload['file'] ?? null;

        if (!$file) {
            return new JsonResponse(['message' => 'No file URL provided'], 400);
        }

        /**
         * @var PresignedUrlService
         */
        $presignedUrlService = $this->getService('file.presigned-url');
        $uri = $presignedUrlService->remove($file);

        return [
            'success' => true,
            'url' => $uri,
        ];
    }

    public function downloadAction(Request $request)
    {
        $payload = $request->getPayload()->all();
        $file = $payload['file'] ?? null;

        if (!$file) {
            return new JsonResponse(['message' => 'No file URL provided'], 400);
        }

        /**
         * @var PresignedUrlService
         */
        $presignedUrlService = $this->getService('file.presigned-url');
        $uri = $presignedUrlService->download($file);

        return [
            'success' => true,
            'url' => $uri,
        ];
    }
}