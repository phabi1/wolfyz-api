<?php

namespace App\HelloAsso\Webhook\Handler;

use App\Core\Events\EventDispatcher;
use App\HelloAsso\Event\OrderSuccessEvent;

class ReceiveOrderHandler implements WebhookHandlerInterface
{
    private EventDispatcher $eventDispatcher;

    public function __construct(EventDispatcher $eventDispatcher)
    {
        $this->eventDispatcher = $eventDispatcher;
    }

    public function handle(array $payload = []): void
    {
        $externalId = $payload['metadata']['external_id'] ?? '';
        $payedAt = strtotime($payload['data']['date']);
        $this->eventDispatcher->dispatch(OrderSuccessEvent::EVENT, new OrderSuccessEvent($externalId, $payedAt));
    }
}