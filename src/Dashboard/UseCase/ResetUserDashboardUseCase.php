<?php

namespace App\Dashboard\UseCase;

use App\Core\UseCase\UseCaseInterface;

/**
 * Removes the layout of the user: back to the default one.
 *
 * @implements UseCaseInterface<GetDashboardInput, DashboardOutput>
 */
final class ResetUserDashboardUseCase implements UseCaseInterface
{
    public function __construct(private readonly Dashboards $dashboards)
    {
    }

    public function execute(object $input)
    {
        $this->dashboards->resetForUser($input->name, $input->userId);
        return $this->dashboards->forUser($input->name, $input->userId, $input->permissions);
    }
}
