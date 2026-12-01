<?php

namespace App\Event\Controller;

use App\Core\Mvc\Controller\ApiController;
use App\Event\UseCase\Registration\CheckoutPaymentUseCase;
use App\File\Presign\PresignedUrlService;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;

class RegistrationController extends ApiController
{
    public function infoAction(Request $request)
    {
        $eventId = (int) $request->attributes->get('id');

        $response = $this->useCaseBus('wolf-events.get_event', ['id' => $eventId]);
        
        return $response;
    }

    /**
     * Event registrations of the signed-in user (route declared "self": the
     * caller is a user, the data is limited to them).
     */
    public function mineAction(Request $request)
    {
        $identity = $request->attributes->get('_identity');
        if (!$identity instanceof \App\Core\Security\Identity || !$identity->isUser()) {
            return new JsonResponse(['message' => 'Forbidden'], 403);
        }

        return $this->useCaseBus('wolf-events.get_user_registrations', [
            'user_id' => (string) $identity->getId(),
            'email' => $identity->getVerifiedEmail(),
        ]);
    }

    public function checkSubscriptionAction(Request $request)
    {
        $data = $request->getPayload()->all();
        $res = $this->useCaseBus('wolf-events.check_subscription', [
            'event_id' => (int) $request->attributes->get('id'),
            'firstname' => $data['firstname'] ?? null,
            'lastname' => $data['lastname'] ?? null,
            'birthdate' => $data['birthdate'] ?? null,
        ]);

        return new JsonResponse($res);
    }

    public function registerAction(Request $request)
    {
        $eventId = (int) $request->attributes->get('id');
        $data = $request->getPayload()->all();

        $contact = $data['contact'] ?? [];

        $errors = [];

        if (empty($contact['firstname'])) {
            $errors['contact.firstname'] = 'required';
        }
        if (empty($contact['lastname'])) {
            $errors['contact.lastname'] = 'required';
        }
        if (empty($contact['email'])) {
            $errors['contact.email'] = 'required';
        }

        if (!empty($contact['email']) && !filter_var($contact['email'], FILTER_VALIDATE_EMAIL)) {
            $errors['contact.email'] = 'invalid';
        }

        $participants = $data['participants'] ?? [];
        if (empty($participants)) {
            $errors['participants'] = 'required';
        }

        foreach ($participants as $participantIndex => $participant) {
            if (empty($participant['firstname'])) {
                $errors['participants.' . $participantIndex . '.firstname'] = 'required';
            }
            if (empty($participant['lastname'])) {
                $errors['participants.' . $participantIndex . '.lastname'] = 'required';
            }

            if (empty($participant['ticket_id'])) {
                $errors['participants.' . $participantIndex . '.ticket_id'] = 'required';
            }

        }

        if (!empty($errors)) {
            return new JsonResponse(['error' => 'invalid_data', 'message' => $errors], 400);
        }

        try {
            // Account of the person registering, sent by the website when
            // they are signed in (the website is trusted: event.registration).
            $userId = $data['user_id'] ?? null;
            $userId = is_string($userId) && $userId !== '' && strlen($userId) <= 64 ? $userId : null;

            $result = $this->useCaseBus('wolf-events.register_to_event', [
                'event_id' => $eventId,
                'contact' => $contact,
                'participants' => $participants,
                'user_id' => $userId,
                'message' => $data['message'] ?? null,
                'payment_method' => isset($data['payment_method']) ? (string) $data['payment_method'] : null,
            ]);

            return [
                'success' => true,
                'message' => 'Inscription réussie',
                'payment_url' => $result['payment_url'] ?? null
            ];
        } catch (\Exception $e) {
            return new JsonResponse(['error' => 'registration_error', 'message' => $e->getMessage()], 400);
        }


    }

    /**
     * Payment page of a registration: GET (token in the query) what the page
     * shows, POST (token and payment_method in the body) starts the payment.
     */
    public function paymentAction(Request $request)
    {
        $params = [
            'event_id' => (int) $request->attributes->get('id'),
            'checkout_id' => (int) $request->attributes->get('checkout_id'),
        ];
        if ($request->isMethod('POST')) {
            $data = $request->getPayload()->all();
            $params['token'] = is_string($data['token'] ?? null) ? $data['token'] : '';
            $params['payment_method'] = is_string($data['payment_method'] ?? null) ? $data['payment_method'] : null;
        } else {
            $params['token'] = (string) $request->query->get('token', '');
        }

        $res = $this->useCaseBus('wolf-events.checkout_payment', $params);

        return match ($res['error'] ?? null) {
            CheckoutPaymentUseCase::ERROR_NOT_FOUND => new JsonResponse($res, 404),
            CheckoutPaymentUseCase::ERROR_NOT_PENDING => new JsonResponse($res, 409),
            CheckoutPaymentUseCase::ERROR_PAYMENT_METHOD => new JsonResponse($res, 400),
            default => $res,
        };
    }

    public function uploadFileAction(Request $request)
    {
        $eventId = $request->attributes->get('id');
        $payload = $request->getPayload()->all();

        if (!isset($eventId)) {
           return new JsonResponse(['message' => 'Event ID is required'], 400);
        }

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
        $path = $presignedUrlService->newKey('event/' . $eventId, (string) $payload['file']);
        $uri = $presignedUrlService->upload($path, $payload['mime_type']);
        return [
            'success' => true,
            'url' => $uri,
            'path' => $path,
        ];
    }

    public function removeFileAction(Request $request)
    {
        $eventId = $request->attributes->get('id');
        $payload = $request->getPayload()->all();
        $file = $payload['file'] ?? null;

        if (!isset($eventId)) {
           return new JsonResponse(['message' => 'Event ID is required'], 400);
        }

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

    public function downloadFileAction(Request $request)
    {
        $eventId = $request->attributes->get('id');
        $payload = $request->getPayload()->all();
        $file = $payload['file'] ?? null;

        if (!isset($eventId)) {
           return new JsonResponse(['message' => 'Event ID is required'], 400);
        }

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