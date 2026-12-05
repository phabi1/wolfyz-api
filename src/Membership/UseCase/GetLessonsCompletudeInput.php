<?php

namespace App\Membership\UseCase;

final class GetLessonsCompletudeInput
{
    public function __construct(
        public readonly int $campaignId,
    ) {
    }
}
