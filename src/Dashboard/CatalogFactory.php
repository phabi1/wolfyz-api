<?php

namespace App\Dashboard;

use App\Core\Di\Container;
use App\Dashboard\Preset\PresetProviderInterface;

/** The catalog with the presets of the services tagged "dashboard.presets" */
final class CatalogFactory
{
    public static function create(Container $container): Catalog
    {
        $providers = [];
        foreach ($container->findByTag('dashboard.presets') as $id) {
            $provider = $container->get($id);
            if (!$provider instanceof PresetProviderInterface) {
                throw new \LogicException("{$id} must implement " . PresetProviderInterface::class);
            }
            $providers[] = $provider;
        }
        return new Catalog($providers);
    }
}
