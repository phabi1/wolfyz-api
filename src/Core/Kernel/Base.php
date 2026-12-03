<?php

namespace App\Core\Kernel;

use App\Core\Di;

abstract class Base
{
    private $container;

    public function getContainer()
    {
        return $this->container;
    }

    public function bootstrap()
    {
        $this->setupDependencyInjection();

        $this->setupConfig();
    }

    private function setupDependencyInjection()
    {
        $definitions = \App\Core\PhpFileCache::remember('services.php', fn () => require APP_DIR . '/config/services.php');

        $container = new Di\Container($definitions);
        $this->container = $container;

    }

    private function setupConfig()
    {
        $env = APP_ENV;
        $this->container->get('parameters')->load(CONFIG_DIR . '/parameters.' . $env . '.php');
    }

    abstract public function run();
}