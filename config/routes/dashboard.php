<?php

use App\Dashboard\Controller\DashboardController;
use App\Dashboard\Permissions;

// Dashboards of the club: layout of the current user, default layout
$requirements = ['name' => '[a-z0-9-]+'];

return [
    'dashboard-get' => [
        'path' => '/dashboards/{name}',
        'methods' => 'GET',
        'controller' => [DashboardController::class, 'get'],
        'self' => true,
        'requirements' => $requirements,
    ],
    'dashboard-mine-save' => [
        'path' => '/dashboards/{name}/me',
        'methods' => 'PUT',
        'controller' => [DashboardController::class, 'saveMine'],
        'self' => true,
        'requirements' => $requirements,
    ],
    'dashboard-mine-reset' => [
        'path' => '/dashboards/{name}/me',
        'methods' => 'DELETE',
        'controller' => [DashboardController::class, 'resetMine'],
        'self' => true,
        'requirements' => $requirements,
    ],
    'dashboard-default-get' => [
        'path' => '/dashboards/{name}/default',
        'methods' => 'GET',
        'controller' => [DashboardController::class, 'getDefault'],
        'permission' => [Permissions::EDIT],
        'requirements' => $requirements,
    ],
    'dashboard-default-save' => [
        'path' => '/dashboards/{name}/default',
        'methods' => 'PUT',
        'controller' => [DashboardController::class, 'saveDefault'],
        'permission' => [Permissions::EDIT],
        'requirements' => $requirements,
    ],
    // Data of the widgets: permissions of the presets reading the source
    'dashboard-source' => [
        'path' => '/dashboards/sources/{source}',
        'methods' => 'GET',
        'controller' => [DashboardController::class, 'source'],
        'self' => true,
        'requirements' => ['source' => '[a-z0-9-]+'],
    ],
];
