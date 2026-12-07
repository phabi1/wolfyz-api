<?php

namespace App\Dashboard\UseCase;

use App\Core\UseCase\UseCaseInterface;

/**
 * Saves the layout of the user: only the widget types their permissions give
 * access to.
 *
 * @implements UseCaseInterface<SaveUserDashboardInput, DashboardOutput>
 */
final class SaveUserDashboardUseCase implements UseCaseInterface
{
    public function __construct(private readonly Dashboards $dashboards)
    {
    }

    public function execute(object $input)
    {
        $this->dashboards->saveForUser($input->name, $input->userId, $input->permissions, $input->widgets);
        return $this->dashboards->forUser($input->name, $input->userId, $input->permissions);
    }
}
