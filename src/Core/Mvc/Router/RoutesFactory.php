<?php

namespace App\Core\Mvc\Router;
use Symfony\Component\Routing\Route;
use Symfony\Component\Routing\RouteCollection;

class RoutesFactory
{
    public static function create()
    {
        $routes = \App\Core\PhpFileCache::remember('routes.php', fn () => require APP_DIR . '/config/routes.php');

        $collection = new RouteCollection();
        foreach ($routes as $name => $info) {
            $collection->add($name, new Route(
                $info['path'],
                array_merge(['_controller' => $info['controller']], $info['defaults'] ?? []),
                $info['requirements'] ?? [],
                // Access control, checked by App\Core\Security\Firewall.
                ($info['options'] ?? []) + [
                    '_auth' => (array) ($info['auth'] ?? ['jwt']),
                    '_permission' => (array) ($info['permission'] ?? []),
                    '_self' => (bool) ($info['self'] ?? false),
                ],
                $info['host'] ?? '',
                $info['schemes'] ?? [],
                $info['methods'] ?? [],
                $info['condition'] ?? ''
            ));
        }
        return $collection;
    }
}