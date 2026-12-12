<?php

return array_merge(
    require __DIR__ . '/services/core.php',
    require __DIR__ . '/services/file.php',
    require __DIR__ . '/services/notification.php',
    require __DIR__ . '/services/billing.php',
    require __DIR__ . '/services/event.php',
    require __DIR__ . '/services/helloasso.php',
    require __DIR__ . '/services/membership.php',
    require __DIR__ . '/services/dashboard.php',
    require __DIR__ . '/services/weather.php',
    require __DIR__ . '/commands.php',
);