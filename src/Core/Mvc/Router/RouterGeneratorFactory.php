<?php

namespace App\Core\Mvc\Router;

use Symfony\Component\Routing\Generator\UrlGenerator;
use Symfony\Component\Routing\RequestContext;
use Symfony\Component\Routing\RouteCollection;

class RouterGeneratorFactory
{
    public static function create(RouteCollection $routes, RequestContext $context)
    {
        $routeGenerator = new UrlGenerator($routes, $context);
        return $routeGenerator;
    }

}