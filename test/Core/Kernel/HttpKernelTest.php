<?php

declare(strict_types=1);

namespace App\Test\Core\Kernel;

use App\Core\Entity\Exception\EntityNotFoundException;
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

    public function testMissingEntityIsANotFoundWithItsMessage(): void
    {
        $kernel = (new ReflectionClass(HttpKernel::class))->newInstanceWithoutConstructor();
        $notFound = new ReflectionMethod(HttpKernel::class, 'notFoundResponse');

        $response = $notFound->invoke($kernel, new EntityNotFoundException('wolf-memberships.campaign', 'Campaign not found.'));
        self::assertSame(404, $response->getStatusCode());
        self::assertSame(['message' => 'Campaign not found.'], json_decode((string) $response->getContent(), true));

        // EntityService throws it without a message
        $response = $notFound->invoke($kernel, new EntityNotFoundException('wolf-memberships.campaign'));
        self::assertSame(['message' => 'Not Found'], json_decode((string) $response->getContent(), true));
    }
}
