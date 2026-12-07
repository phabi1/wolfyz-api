<?php

namespace App\HelloAsso\Sdk;

class Auth
{
    /**
     * Summary of client
     * @var Client
     */
    private $client;

    /**
     * Summary of httpClient
     * @var \GuzzleHttp\Client
     */
    private $httpClient;

    private $storage;

    /**
     * @param \GuzzleHttp\Client|null $httpClient HTTP client of the OAuth calls (tests)
     */
    public function __construct(Client $client, \App\HelloAsso\Sdk\Auth\Storage\StorageInterface $storage, ?\GuzzleHttp\Client $httpClient = null)
    {
        $this->client = $client;
        $this->storage = $storage;

        $this->httpClient = $httpClient ?? new \GuzzleHttp\Client([
            'base_uri' => $this->client->getBaseUri(),
            'headers' => [
                'Content-Type' => 'application/json',
            ]
        ]);
    }

    public function getAccessToken()
    {
        $token = $this->storage->getToken();
        if (!$token) {
            $token = $this->fetchAccessToken();
            if (!$token) {
                throw new \Exception('Unable to fetch access token from HelloAsso API');
            }
            $this->storage->setToken($token);
            $accessToken = $token['access_token'];
        } else {
            if (time() < $token['expires_at']) {
                $accessToken = $token['access_token'];
            } elseif (isset($token['refresh_token'])) {
                // An expired or revoked refresh token (HelloAsso keeps them
                // about a month) must not block the payments: new token.
                try {
                    $token = $this->refreshAccessToken($token['refresh_token']);
                } catch (\GuzzleHttp\Exception\ClientException $e) {
                    $token = null;
                }
                $token = $token ?: $this->fetchAccessToken();
                if (!$token) {
                    throw new \Exception('Unable to refresh access token from HelloAsso API');
                }
                $this->storage->setToken($token);
                $accessToken = $token['access_token'];
            } else {
                $token = $this->fetchAccessToken();
                if (!$token) {
                    throw new \Exception('Unable to fetch access token from HelloAsso API');
                }
                $this->storage->setToken($token);
                $accessToken = $token['access_token'];
            }
        }
        return $accessToken;
    }

    private function fetchAccessToken()
    {
        $response = $this->httpClient->request('POST', 'oauth2/token', [
            'form_params' => [
                'client_id' => $this->client->getApiKey(),
                'client_secret' => $this->client->getApiSecret(),
                'grant_type' => 'client_credentials',
            ],
        ]);

        if ($response->getStatusCode() === 200) {
            $data = json_decode($response->getBody(), true);
            return [
                'access_token' => $data['access_token'],
                'refresh_token' => $data['refresh_token'],
                'token_type' => $data['token_type'],
                'expires_at' => time() + $data['expires_in'] - 60, // 60 seconds buffer
            ];
        }

        return null;
    }

    private function refreshAccessToken($refreshToken)
    {
        $response = $this->httpClient->request('POST', 'oauth2/token', [
            'form_params' => [
                'client_id' => $this->client->getApiKey(),
                'client_secret' => $this->client->getApiSecret(),
                'grant_type' => 'refresh_token',
                'refresh_token' => $refreshToken,
            ],
        ]);

        if ($response->getStatusCode() === 200) {
            $data = json_decode($response->getBody(), true);
            return [
                'access_token' => $data['access_token'],
                'refresh_token' => $data['refresh_token'],
                'token_type' => $data['token_type'],
                'expires_at' => time() + $data['expires_in'] - 60, // 60 seconds buffer
            ];
        }

        return null;
    }
}