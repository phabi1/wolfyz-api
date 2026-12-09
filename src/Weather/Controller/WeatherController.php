<?php

namespace App\Weather\Controller;

use App\Core\Mvc\Controller\ApiController;
use App\Core\Security\Identity;
use App\Weather\Geocoding;
use App\Weather\WeatherUnavailableException;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;

class WeatherController extends ApiController
{
    /**
     * Places matching ?name= (place of the weather widget)
     *
     * @return array<string, mixed>|JsonResponse
     */
    public function geocodingAction(Request $request): array|JsonResponse
    {
        $identity = $request->attributes->get('_identity');
        if (!$identity instanceof Identity || !$identity->isUser()) {
            return new JsonResponse(['message' => 'Forbidden'], 403);
        }
        $geocoding = $this->getService('wolf-weather.geocoding');
        if (!$geocoding instanceof Geocoding) {
            throw new \LogicException('wolf-weather.geocoding must be a ' . Geocoding::class);
        }
        try {
            return ['items' => $geocoding->search((string) $request->query->get('name', ''))];
        } catch (\InvalidArgumentException $e) {
            return new JsonResponse(['error' => 'invalid_parameters', 'message' => $e->getMessage()], 400);
        } catch (WeatherUnavailableException $e) {
            return new JsonResponse(['error' => 'weather_unavailable', 'message' => $e->getMessage()], 503);
        }
    }
}
