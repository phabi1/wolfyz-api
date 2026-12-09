<?php

namespace App\Membership\Dashboard\Source;

use App\Dashboard\Source\SourceInterface;
use App\Core\UseCase\UseCaseBus;
use App\Membership\UseCase\GetLessonsCompletudeInput;
use App\Membership\UseCase\GetLessonsCompletudeOutput;

class LessonsCompletude implements SourceInterface
{
    private $useCaseBus;

    public function __construct(UseCaseBus $useCaseBus)
    {
        $this->useCaseBus = $useCaseBus;
    }

    public function source(array $data = []): array
    {
        $campaignId = $data['campaign_id'] ?? null;
        if (!$campaignId) {
            throw new \Exception("Campaign ID is required for lesson completude source");
        }

        /** @var GetLessonsCompletudeOutput $result */
        $result = $this->useCaseBus->execute('wolf-memberships.get_lessons_completude', new GetLessonsCompletudeInput(
            campaignId: (int) $campaignId,
        ));

        return [
            'sessions' => $result->lessons
        ];
    }
}
