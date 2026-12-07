<?php

use App\Core\Entity\Definition\Field;

return [
    // Dashboard of the club, with its default layout (list of widgets)
    'wolf-dashboard.dashboard' => [
        'table' => 'wolf_dashboard',
        'fields' => [
            'id' => ['type' => Field::TYPE_INTEGER],
            'name' => ['type' => Field::TYPE_STRING, 'required' => true],
            'widgets' => ['type' => Field::TYPE_JSON, 'nullable' => true],
            'updated_at' => ['type' => Field::TYPE_DATETIME, 'nullable' => true, 'readonly' => true],
        ],
    ],
    // Layout of a dashboard customized by a user ("sub" of the auth server)
    'wolf-dashboard.user_dashboard' => [
        'table' => 'wolf_dashboard_user',
        'fields' => [
            'id' => ['type' => Field::TYPE_INTEGER],
            'dashboard_id' => ['type' => Field::TYPE_INTEGER, 'required' => true],
            'user_id' => ['type' => Field::TYPE_STRING, 'required' => true],
            'widgets' => ['type' => Field::TYPE_JSON, 'nullable' => true],
            'updated_at' => ['type' => Field::TYPE_DATETIME, 'nullable' => true, 'readonly' => true],
        ],
    ],
];
