<?php

namespace App\Dashboard\Controller;

use App\Core\Mvc\Controller\ApiController;
use App\Core\Security\Identity;
use App\Dashboard\Catalog;
use App\Dashboard\Source\SourceBus;
use App\Dashboard\Source\SourceUnavailableException;
use App\Dashboard\UseCase\DashboardException;
use App\Dashboard\UseCase\DashboardOutput;
use App\Dashboard\UseCase\GetDashboardInput;
use App\Dashboard\UseCase\GetDefaultDashboardInput;
use App\Dashboard\UseCase\SaveDefaultDashboardInput;
use App\Dashboard\UseCase\SaveUserDashboardInput;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;

/**
 * Dashboards of the club: the layout of the current user ("self" routes), the
 * default layout and the data of the widgets (sources).
 */
class DashboardController extends ApiController
{
    /** @return array<string, mixed>|JsonResponse */
    public function getAction(Request $request): array|JsonResponse
    {
        return $this->forUser($request, fn (Identity $identity) => $this->useCaseBus(
            'wolf-dashboard.get_dashboard',
            self::userInput($request, $identity)
        ));
    }

    /** @return array<string, mixed>|JsonResponse */
    public function saveMineAction(Request $request): array|JsonResponse
    {
        $body = $request->getPayload()->all();
        return $this->forUser($request, fn (Identity $identity) => $this->useCaseBus(
            'wolf-dashboard.save_user_dashboard',
            new SaveUserDashboardInput(
                name: (string) $request->attributes->get('name'),
                userId: (string) $identity->getId(),
                permissions: $identity->getPermissions(),
                widgets: $body['widgets'] ?? null,
            )
        ));
    }

    /** @return array<string, mixed>|JsonResponse */
    public function resetMineAction(Request $request): array|JsonResponse
    {
        return $this->forUser($request, fn (Identity $identity) => $this->useCaseBus(
            'wolf-dashboard.reset_user_dashboard',
            self::userInput($request, $identity)
        ));
    }

    /** @return array<string, mixed>|JsonResponse */
    public function getDefaultAction(Request $request): array|JsonResponse
    {
        return $this->handle(fn () => $this->useCaseBus(
            'wolf-dashboard.get_default_dashboard',
            new GetDefaultDashboardInput((string) $request->attributes->get('name'))
        ));
    }

    /** @return array<string, mixed>|JsonResponse */
    public function saveDefaultAction(Request $request): array|JsonResponse
    {
        $body = $request->getPayload()->all();
        return $this->handle(fn () => $this->useCaseBus(
            'wolf-dashboard.save_default_dashboard',
            new SaveDefaultDashboardInput(
                name: (string) $request->attributes->get('name'),
                widgets: $body['widgets'] ?? null,
            )
        ));
    }

    /**
     * Data of a widget: the source read by its preset (settings.source),
     * granted with the permissions of the presets reading it
     *
     * @return array<string, mixed>|JsonResponse
     */
    public function sourceAction(Request $request): array|JsonResponse
    {
        $identity = $request->attributes->get('_identity');
        if (!$identity instanceof Identity || !$identity->isUser()) {
            return new JsonResponse(['message' => 'Forbidden'], 403);
        }

        $source = (string) $request->attributes->get('source');
        $catalog = $this->getService('wolf-dashboard.catalog');
        if (!$catalog instanceof Catalog) {
            throw new \LogicException('wolf-dashboard.catalog must be a ' . Catalog::class);
        }
        $permissions = $catalog->sourcePermissions($source);
        if ($permissions === null) {
            return new JsonResponse(['error' => 'source_not_found', 'message' => "Source \"{$source}\" not found."], 404);
        }
        if ($permissions !== [] && !$identity->hasPermission(...$permissions)) {
            return new JsonResponse(['message' => 'Forbidden'], 403);
        }

        $sources = $this->getService('wolf-dashboard.sources');
        if (!$sources instanceof SourceBus) {
            throw new \LogicException('wolf-dashboard.sources must be a ' . SourceBus::class);
        }
        try {
            return ['data' => $sources->getData($source, $request->query->all())];
        } catch (\InvalidArgumentException $e) {
            return new JsonResponse(['error' => 'invalid_parameters', 'message' => $e->getMessage()], 400);
        } catch (SourceUnavailableException $e) {
            return new JsonResponse(['error' => 'source_unavailable', 'message' => $e->getMessage()], 503);
        }
    }

    private static function userInput(Request $request, Identity $identity): GetDashboardInput
    {
        return new GetDashboardInput(
            name: (string) $request->attributes->get('name'),
            userId: (string) $identity->getId(),
            permissions: $identity->getPermissions(),
        );
    }

    /**
     * @param callable(Identity): DashboardOutput $callback
     * @return array<string, mixed>|JsonResponse
     */
    private function forUser(Request $request, callable $callback): array|JsonResponse
    {
        $identity = $request->attributes->get('_identity');
        if (!$identity instanceof Identity || !$identity->isUser()) {
            return new JsonResponse(['message' => 'Forbidden'], 403);
        }
        return $this->handle(fn () => $callback($identity));
    }

    /**
     * @param callable(): DashboardOutput $callback
     * @return array<string, mixed>|JsonResponse
     */
    private function handle(callable $callback): array|JsonResponse
    {
        try {
            return $callback()->toArray();
        } catch (DashboardException $e) {
            $status = $e->errorCode === DashboardException::DASHBOARD_NOT_FOUND ? 404 : 400;
            return new JsonResponse(['error' => $e->errorCode, 'message' => $e->getMessage()], $status);
        }
    }
}
