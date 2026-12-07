<?php

namespace App\Dashboard\UseCase;

use App\Core\UseCase\UseCaseInterface;

/**
 * The default layout of a dashboard, with every widget type.
 *
 * @implements UseCaseInterface<GetDefaultDashboardInput, DashboardOutput>
 */
final class GetDefaultDashboardUseCase implements UseCaseInterface
{
    public function __construct(private readonly Dashboards $dashboards)
    {
    }

    public function execute(object $input)
    {
        return $this->dashboards->defaultLayout($input->name);
    }
}
