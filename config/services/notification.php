<?php

return [
    // Client of the notifications service (config: notifications.*)
    'notification.client' => [
        'class' => \App\Notification\NotificationClient::class,
        'arguments' => ['!notifications.server', '!notifications.key_id', '!notifications.secret']
    ]
];
