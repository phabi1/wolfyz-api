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
    // Teachers of a lesson: they take its attendance
    'membership-attendance-lesson-teachers' => [
        'path' => '/membership/campaigns/{campaign_id}/lessons/{lesson_id}/teachers',
        'methods' => 'GET',
        'controller' => [AttendanceController::class, 'teachers'],
        'permission' => Permissions::ANY_VIEW,
        'requirements' => [
            'campaign_id' => '\d+',
            'lesson_id' => '\d+',
        ],
    ],
    'membership-attendance-lesson-teachers-save' => [
        'path' => '/membership/campaigns/{campaign_id}/lessons/{lesson_id}/teachers',
        'methods' => 'PUT',
        'controller' => [AttendanceController::class, 'saveTeachers'],
        'permission' => [Permissions::CAMPAIGN_EDIT],
        'requirements' => [
            'campaign_id' => '\d+',
            'lesson_id' => '\d+',
        ],
    ],
];
