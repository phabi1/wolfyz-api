<?php

namespace App\Dashboard\Source;

use App\Core\Di\Container;
use App\Core\Di\ContainerAwareInterface;
use App\Core\Di\Locator;

/** The dashboard sources, by name (tag "dashboard.source") */
class SourceBus implements ContainerAwareInterface
{
    private Container $container;

    private ?Locator $locator = null;

    public function setContainer(Container $container): void
    {
        $this->container = $container;
    }

    /** @param array<string, mixed> $params */
    public function getData(string $name, array $params = []): mixed
    {
        return $this->resolve($name)->source($params);
    }

    private function resolve(string $name): SourceInterface
    {
        if ($this->locator === null) {
            $this->locator = new Locator('dashboard.source');
            $this->locator->setContainer($this->container);
        }

        $source = $this->locator->get($name);
        if (!$source instanceof SourceInterface) {
            throw new \LogicException("Dashboard source \"{$name}\" not found.");
        }
        return $source;
    }
}
