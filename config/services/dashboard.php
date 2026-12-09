<?php

$useCase = fn (string $class, string $name) => [
    'class' => $class,
    'arguments' => ['@wolf-dashboard.dashboards'],
    'tags' => [['name' => 'use-case', 'value' => 'wolf-dashboard.' . $name]],
    'shared' => false,
];

return [
    // Presets of the modules: services tagged "dashboard.presets"
    'wolf-dashboard.catalog' => [
        'factory' => [\App\Dashboard\CatalogFactory::class, 'create'],
        'arguments' => ['self'],
    ],
    'wolf-dashboard.presets' => [
        'class' => \App\Dashboard\Preset\ClubPresets::class,
        'tags' => [['name' => 'dashboard.presets']],
    ],
    'wolf-dashboard.dashboards' => [
        'class' => \App\Dashboard\UseCase\Dashboards::class,
        'arguments' => ['@entity.manager', '@wolf-dashboard.catalog'],
    ],
    'wolf-dashboard.sources' => [
        'class' => \App\Dashboard\Source\SourceBus::class,
    ],
    'wolf-dashboard.use-case.get_dashboard' => $useCase(\App\Dashboard\UseCase\GetDashboardUseCase::class, 'get_dashboard'),
    'wolf-dashboard.use-case.save_user_dashboard' => $useCase(\App\Dashboard\UseCase\SaveUserDashboardUseCase::class, 'save_user_dashboard'),
    'wolf-dashboard.use-case.reset_user_dashboard' => $useCase(\App\Dashboard\UseCase\ResetUserDashboardUseCase::class, 'reset_user_dashboard'),
    'wolf-dashboard.use-case.get_default_dashboard' => $useCase(\App\Dashboard\UseCase\GetDefaultDashboardUseCase::class, 'get_default_dashboard'),
    'wolf-dashboard.use-case.save_default_dashboard' => $useCase(\App\Dashboard\UseCase\SaveDefaultDashboardUseCase::class, 'save_default_dashboard'),
];
