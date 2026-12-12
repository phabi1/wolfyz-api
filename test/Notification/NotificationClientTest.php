<?php

declare(strict_types=1);

namespace App\Test\Notification;

use App\Notification\NotificationClient;
use App\Notification\NotificationException;
use App\Notification\Signer;
use GuzzleHttp\Client;
use GuzzleHttp\Exception\ConnectException;
use GuzzleHttp\Handler\MockHandler;
use GuzzleHttp\HandlerStack;
use GuzzleHttp\Middleware;
use GuzzleHttp\Psr7\Request;
use GuzzleHttp\Psr7\Response;
use PHPUnit\Framework\TestCase;
use Psr\Http\Message\RequestInterface;

final class NotificationClientTest extends TestCase
{
    /** @var list<array{request: RequestInterface}> */
    private array $history = [];

    /**
     * Same reference value as tests/SignerTest.php of the notifications
     * service: the two copies of the signer must agree.
     */
    public function testSignatureMatchesTheNotificationsService(): void
    {
        self::assertSame(
            '615b43f54a22ed1422e038c25c6eb7b324143e0aa965fd8244dd3338f6254438',
            Signer::sign('reference-secret-0123456789', 'post', '/notifications', ['b' => '2', 'a' => 'x y'], '{"type":"test"}', 'NKREFERENCE0000000', 1767225600),
        );
    }

    public function testPublishesASignedRequest(): void
    {
        $client = $this->client(new Response(201, [], '{"success":true,"id":"abc","duplicate":false}'));

        $result = $client->publish(['type' => 'test', 'user' => 'u1', 'title' => 'Bonjour']);

        self::assertSame('abc', $result['id']);
        $request = $this->history[0]['request'];
        self::assertSame('POST', $request->getMethod());
        self::assertSame('https://notifications.test/notifications', (string) $request->getUri());
        $body = (string) $request->getBody();
        self::assertSame(['type' => 'test', 'user' => 'u1', 'title' => 'Bonjour'], json_decode($body, true));
        $expires = (int) $request->getHeaderLine(Signer::EXPIRES);
        self::assertSame('NKTEST0000', $request->getHeaderLine(Signer::KEY));
        self::assertSame(
            Signer::sign('test-secret-test-secret', 'POST', '/notifications', [], $body, 'NKTEST0000', $expires),
            $request->getHeaderLine(Signer::SIGNATURE),
        );
    }

    public function testErrorOfTheService(): void
    {
        $client = $this->client(new Response(400, [], '{"success":false,"error":{"code":"InvalidNotification","message":"\"type\" is required"}}'));

        try {
            $client->publish([]);
            self::fail('No exception');
        } catch (NotificationException $e) {
            self::assertSame(400, $e->getCode());
            self::assertStringContainsString('InvalidNotification', $e->getMessage());
            self::assertFalse($e->isUnreachable());
        }
    }

    public function testUnreachableService(): void
    {
        $client = $this->client(new ConnectException('Connection refused', new Request('POST', 'https://notifications.test/notifications')));

        try {
            $client->publish(['type' => 'test']);
            self::fail('No exception');
        } catch (NotificationException $e) {
            self::assertTrue($e->isUnreachable());
        }
    }

    public function testDeletesASignedRequest(): void
    {
        $client = $this->client(
            new Response(200, [], '{"success":true,"deleted":true,"cancelled_emails":0}'),
            new Response(404, [], '{"success":false,"error":{"code":"NotFound","message":"No such notification"}}'),
            new Response(500, [], '{"success":false,"error":{"code":"InternalError","message":"Internal error"}}'),
        );

        self::assertTrue($client->delete('abc'));
        $request = $this->history[0]['request'];
        self::assertSame('DELETE', $request->getMethod());
        self::assertSame('https://notifications.test/notifications/abc', (string) $request->getUri());
        self::assertSame('', (string) $request->getBody());
        self::assertSame(
            Signer::sign('test-secret-test-secret', 'DELETE', '/notifications/abc', [], '', 'NKTEST0000', (int) $request->getHeaderLine(Signer::EXPIRES)),
            $request->getHeaderLine(Signer::SIGNATURE),
        );

        // Already deleted
        self::assertFalse($client->delete('abc'));

        $this->expectException(NotificationException::class);
        $client->delete('abc');
    }

    public function testDeletesAGroupWithASignedQuery(): void
    {
        $client = $this->client(new Response(200, [], '{"success":true,"deleted":2}'));

        self::assertSame(2, $client->deleteGroup('membership-request-8'));
        $request = $this->history[0]['request'];
        self::assertSame('DELETE', $request->getMethod());
        self::assertSame('https://notifications.test/notifications?group=membership-request-8', (string) $request->getUri());
        self::assertSame(
            Signer::sign('test-secret-test-secret', 'DELETE', '/notifications', ['group' => 'membership-request-8'], '', 'NKTEST0000', (int) $request->getHeaderLine(Signer::EXPIRES)),
            $request->getHeaderLine(Signer::SIGNATURE),
        );
    }

    public function testNotConfigured(): void
    {
        $client = new NotificationClient(null, null, null);

        self::assertFalse($client->isConfigured());
        $this->expectException(NotificationException::class);
        $client->publish(['type' => 'test']);
    }

    private function client(Response|\Throwable ...$responses): NotificationClient
    {
        $stack = HandlerStack::create(new MockHandler($responses));
        $stack->push(Middleware::history($this->history));

        return new NotificationClient('https://notifications.test/', 'NKTEST0000', 'test-secret-test-secret', new Client(['handler' => $stack]));
    }
}
