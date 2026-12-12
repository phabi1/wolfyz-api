<?php

namespace App\Notification;

use GuzzleHttp\Client;
use GuzzleHttp\ClientInterface;
use GuzzleHttp\Exception\ConnectException;
use GuzzleHttp\Exception\GuzzleException;

/**
 * Client of the notifications service: in-app notifications (inbox of a user
 * of the auth server) and queued emails, sent with retries by the service.
 *
 *   $notifications->publish([
 *       'type' => 'membership.request.approved',
 *       'idempotency_key' => 'membership-request-42-approved',
 *       'group' => 'membership-request-42',     // deleted together
 *       'user' => $authSubject,                  // in-app
 *       'title' => 'Adhésion validée', 'link' => '…',
 *       'email' => ['to' => '…', 'subject' => '…', 'html' => '…', 'text' => '…'],
 *   ]);
 *   $notifications->delete($result['id']);       // out of every inbox
 *   $notifications->deleteGroup('membership-request-42'); // the whole group
 *
 * Parameters notifications.server, key_id, secret (access key created on the
 * service: bin/console key:create api).
 */
class NotificationClient
{
    private ClientInterface $http;

    public function __construct(
        private ?string $server,
        private ?string $keyId,
        private ?string $secret,
        ?ClientInterface $http = null,
    ) {
        $this->http = $http ?? new Client(['timeout' => 10, 'connect_timeout' => 5]);
    }

    /**
     * Whether notifications.server, key_id and secret are set.
     */
    public function isConfigured(): bool
    {
        foreach ([$this->server, $this->keyId, $this->secret] as $value) {
            if ($value === null || trim($value) === '') {
                return false;
            }
        }

        return true;
    }

    /**
     * @param array<string, mixed> $notification see the README of the service
     * @return array<string, mixed> response: id, duplicate, in_app, emails
     *
     * @throws NotificationException when the service did not accept it
     */
    public function publish(array $notification): array
    {
        return $this->request('POST', '/notifications', $notification);
    }

    /**
     * Notification and status of its emails.
     *
     * @return array<string, mixed>
     */
    public function status(string $id): array
    {
        return $this->request('GET', '/notifications/' . rawurlencode($id));
    }

    /**
     * Deletes a notification published with this key: out of every inbox,
     * its emails not sent yet are cancelled.
     *
     * @param string $id "id" returned by publish()
     * @return bool false when it no longer exists (already deleted, purged)
     *
     * @throws NotificationException when the service did not delete it
     */
    public function delete(string $id): bool
    {
        try {
            $this->request('DELETE', '/notifications/' . rawurlencode($id));
        } catch (NotificationException $e) {
            if ($e->getCode() === 404) {
                return false;
            }
            throw $e;
        }

        return true;
    }

    /**
     * Deletes the notifications of a group published with this key (the
     * "group" given to publish()): out of every inbox, their emails not sent
     * yet are cancelled.
     *
     * @return int how many were deleted (0 when none)
     *
     * @throws NotificationException when the service did not delete them
     */
    public function deleteGroup(string $group): int
    {
        $result = $this->request('DELETE', '/notifications', null, ['group' => $group]);

        return (int) ($result['deleted'] ?? 0);
    }

    /**
     * @param array<string, mixed>|null $body
     * @param array<string, string> $query
     * @return array<string, mixed>
     */
    private function request(string $method, string $path, ?array $body = null, array $query = []): array
    {
        if (!$this->isConfigured()) {
            throw new NotificationException('The notifications service is not configured: set notifications.server, key_id and secret in the parameters');
        }

        $content = $body === null ? '' : (string) json_encode($body, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
        $expires = time() + 300;
        $headers = [
            'Accept' => 'application/json',
            Signer::KEY => (string) $this->keyId,
            Signer::EXPIRES => (string) $expires,
            Signer::SIGNATURE => Signer::sign((string) $this->secret, $method, $path, $query, $content, (string) $this->keyId, $expires),
        ];
        if ($body !== null) {
            $headers['Content-Type'] = 'application/json';
        }

        try {
            $response = $this->http->request($method, rtrim((string) $this->server, '/') . Signer::canonicalPath($path)
                . ($query !== [] ? '?' . Signer::canonicalQuery($query) : ''), [
                'headers' => $headers,
                'body' => $content,
                'http_errors' => false,
            ]);
        } catch (ConnectException $e) {
            // Not sent: safe to deliver another way
            throw new NotificationException('Notifications service unreachable: ' . $e->getMessage(), 0, $e, true);
        } catch (GuzzleException $e) {
            // May have been received (timeout while waiting for the answer)
            throw new NotificationException('Notifications service: ' . $e->getMessage(), 0, $e);
        }

        $json = json_decode((string) $response->getBody(), true);
        $status = $response->getStatusCode();
        if ($status < 200 || $status >= 300 || !is_array($json) || ($json['success'] ?? false) !== true) {
            $error = is_array($json) && is_array($json['error'] ?? null) ? $json['error'] : [];
            throw new NotificationException(sprintf(
                'Notifications service: %d %s: %s',
                $status,
                (string) ($error['code'] ?? 'Error'),
                (string) ($error['message'] ?? substr((string) $response->getBody(), 0, 200)),
            ), $status);
        }

        return $json;
    }
}
