<?php

namespace App\Dashboard\UseCase;

use App\Core\UseCase\UseCaseInterface;

/**
 * Saves the default layout of a dashboard, seen by the users who did not
 * customize theirs.
 *
 * @implements UseCaseInterface<SaveDefaultDashboardInput, DashboardOutput>
 */
final class SaveDefaultDashboardUseCase implements UseCaseInterface
{
    public function __construct(private readonly Dashboards $dashboards)
    {
    }

    public function execute(object $input)
    {
        $this->dashboards->saveDefault($input->name, $input->widgets);
        return $this->dashboards->defaultLayout($input->name);
    }
}
