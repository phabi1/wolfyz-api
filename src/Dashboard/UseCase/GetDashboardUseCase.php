<?php

namespace App\Dashboard\UseCase;

use App\Core\UseCase\UseCaseInterface;

/**
 * The dashboard of the user: their layout, or the default one until they
 * customize it, limited to the widgets their permissions give access to.
 *
 * @implements UseCaseInterface<GetDashboardInput, DashboardOutput>
 */
final class GetDashboardUseCase implements UseCaseInterface
{
    public function __construct(private readonly Dashboards $dashboards)
    {
    }

    public function execute(object $input)
    {
        return $this->dashboards->forUser($input->name, $input->userId, $input->permissions);
    }
}
