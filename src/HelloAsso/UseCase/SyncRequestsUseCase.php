<?php

namespace App\HelloAsso\UseCase;

use App\HelloAsso\Sdk\Client;
use App\Core\UseCase\UseCaseInterface;

/**
 * @implements UseCaseInterface<SyncRequestsInput, void>
 */
class SyncRequestsUseCase implements UseCaseInterface
{
    private Client $client;

    public function __construct(Client $client)
    {
        $this->client = $client;
    }
    public function execute(object $input)
    {
        $orders = $this->client->getOrders()->list('Membership', 'adhesion-2026-2027');
        var_dump($orders);
    }
}