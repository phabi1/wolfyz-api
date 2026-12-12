<?php

namespace App\Membership\UseCase\Attendance;

/**
 * A request on the attendance register that cannot be fulfilled: the code is
 * returned to the client (lesson_not_found => 404, not_teacher => 403, the
 * others => 400).
 */
final class AttendanceException extends \RuntimeException
{
    public const LESSON_NOT_FOUND = 'lesson_not_found';
    public const INVALID_DATE = 'invalid_date';
    public const DATE_OUT_OF_CAMPAIGN = 'date_out_of_campaign';
    public const MEMBER_NOT_ENROLLED = 'member_not_enrolled';
    /** The attendance of a lesson is taken by its teachers (and the managers) */
    public const NOT_TEACHER = 'not_teacher';
    public const INVALID_TEACHER = 'invalid_teacher';

    public function __construct(public readonly string $errorCode, string $message)
    {
        parent::__construct($message);
    }
}
