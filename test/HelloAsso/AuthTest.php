<?php

namespace App\Test\HelloAsso;

use App\HelloAsso\Sdk\Auth;
use App\HelloAsso\Sdk\Auth\Storage\MemoryStorage;
use App\HelloAsso\Sdk\Client;
use GuzzleHttp\Handler\MockHandler;
use GuzzleHttp\HandlerStack;
use GuzzleHttp\Middleware;
use GuzzleHttp\Psr7\Response;
use PHPUnit\Framework\TestCase;

class AuthTest extends TestCase
{
    /** @var list<array<string, mixed>> */
    private array $requests = [];

    public function testValidTokenIsReused(): void
    {
        $storage = $this->storage(['access_token' => 'current', 'refresh_token' => 'r1', 'expires_at' => time() + 600]);

        $this->assertSame('current', $this->auth($storage, [])->getAccessToken());
        $this->assertSame([], $this->requests);
    }

    public function testExpiredTokenIsRefreshed(): void
    {
        $storage = $this->storage(['access_token' => 'old', 'refresh_token' => 'r1', 'expires_at' => time() - 10]);

        $token = $this->auth($storage, [$this->tokenResponse('refreshed')])->getAccessToken();

        $this->assertSame('refreshed', $token);
        $this->assertSame(['refresh_token'], array_column($this->requests, 'grant_type'));
        $this->assertSame('refreshed', $storage->getToken()['access_token']);
    }

    public function testRefusedRefreshTokenFallsBackToClientCredentials(): void
    {
        $storage = $this->storage(['access_token' => 'old', 'refresh_token' => 'expired', 'expires_at' => time() - 10]);

        $token = $this->auth($storage, [
            new Response(404, [], '{"error":"invalid_request","error_description":"refresh token failure"}'),
            $this->tokenResponse('new'),
        ])->getAccessToken();

        $this->assertSame('new', $token);
        $this->assertSame(['refresh_token', 'client_credentials'], array_column($this->requests, 'grant_type'));
        $this->assertSame('new', $storage->getToken()['access_token']);
    }

    /** @param array<string, mixed> $token */
    private function storage(array $token): MemoryStorage
    {
        $storage = new MemoryStorage();
        $storage->setToken($token);

        return $storage;
    }

    /** @param list<Response> $responses */
    private function auth(MemoryStorage $storage, array $responses): Auth
    {
        $stack = HandlerStack::create(new MockHandler($responses));
        $stack->push(Middleware::mapRequest(function ($request) {
            parse_str((string) $request->getBody(), $form);
            $this->requests[] = $form;

            return $request;
        }));

        return new Auth(
            new Client('key', 'secret', 'club', ['auth_storage' => 'memory']),
            $storage,
            new \GuzzleHttp\Client(['handler' => $stack, 'base_uri' => 'https://helloasso.test/']),
        );
    }

    private function tokenResponse(string $accessToken): Response
    {
        return new Response(200, [], json_encode([
            'access_token' => $accessToken,
            'refresh_token' => $accessToken . '-refresh',
            'token_type' => 'bearer',
            'expires_in' => 1800,
        ]));
    }
}
