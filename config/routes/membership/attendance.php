<?php

use App\Membership\Controller\AttendanceController;
use App\Membership\Permissions;

// Attendance register of the lessons
return [
    'membership-attendance-get' => [
        'path' => '/membership/campaigns/{campaign_id}/lessons/{lesson_id}/attendance',
        'methods' => 'GET',
        'controller' => [AttendanceController::class, 'get'],
        'permission' => Permissions::ATTENDANCE_READ,
        'requirements' => [
            'campaign_id' => '\d+',
            'lesson_id' => '\d+',
        ],
    ],
    'membership-attendance-save' => [
        'path' => '/membership/campaigns/{campaign_id}/lessons/{lesson_id}/attendance',
        'methods' => 'PUT',
        'controller' => [AttendanceController::class, 'save'],
        'permission' => [Permissions::ATTENDANCE_EDIT, Permissions::CAMPAIGN_EDIT],
        'requirements' => [
            'campaign_id' => '\d+',
            'lesson_id' => '\d+',
        ],
    ],
    'membership-attendance-lesson-occurrences' => [
        'path' => '/membership/campaigns/{campaign_id}/lessons/{lesson_id}/occurrences',
        'methods' => 'GET',
        'controller' => [AttendanceController::class, 'occurrences'],
        'permission' => Permissions::ATTENDANCE_READ,
        'requirements' => [
            'campaign_id' => '\d+',
            'lesson_id' => '\d+',
        ],
    ],
];
