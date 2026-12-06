<?php

namespace App\HelloAsso\UseCase;

use App\HelloAsso\Sdk\Client;
use App\Core\UseCase\UseCaseInterface;

/**
 * @implements UseCaseInterface<SyncRequestsInput, void>
 */
final class SyncRequestsUseCase implements UseCaseInterface
{

    public function __construct(private readonly Client $client)
    {
    }
    public function execute(object $input)
    {
        $orders = $this->client->getOrders()->list('Membership', 'adhesion-2026-2027');
        var_dump($orders);
    }
}