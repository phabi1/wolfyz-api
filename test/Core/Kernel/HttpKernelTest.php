<?php

declare(strict_types=1);

namespace App\Test\Core\Kernel;

use App\Core\Kernel\HttpKernel;
use PHPUnit\Framework\TestCase;
use ReflectionClass;
use ReflectionMethod;
use Symfony\Component\HttpFoundation\JsonResponse;

final class HttpKernelTest extends TestCase
{
    public function testWithCorsAddsExpectedHeaders(): void
    {
        $kernel = (new ReflectionClass(HttpKernel::class))->newInstanceWithoutConstructor();
        $response = new JsonResponse(['ok' => true]);

        (new ReflectionMethod(HttpKernel::class, 'withCors'))->invoke($kernel, $response, 'https://club.wolfzy.local');

        self::assertSame('https://club.wolfzy.local', $response->headers->get('Access-Control-Allow-Origin'));
        self::assertSame('GET, POST, PUT, DELETE, OPTIONS', $response->headers->get('Access-Control-Allow-Methods'));
        self::assertSame('Content-Type, Authorization, X-Api-Key', $response->headers->get('Access-Control-Allow-Headers'));
    }
}
