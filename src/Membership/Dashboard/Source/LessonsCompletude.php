<?php

namespace App\Membership\Dashboard\Source;

use App\Core\UseCase\UseCaseBus;
use App\Dashboard\Source\SourceInterface;
use App\Membership\UseCase\GetLessonsCompletudeInput;
use App\Membership\UseCase\GetLessonsCompletudeOutput;

/**
 * Participants of each lesson of a campaign against its maximum: the lesson
 * completude widget. Parameter campaign_id.
 */
class LessonsCompletude implements SourceInterface
{
    public function __construct(private readonly UseCaseBus $useCaseBus)
    {
    }

    /** @return array{lessons: list<array{id: int, day: int, lesson_start: int|null, lesson_end: int|null, participant_max: int, participant_nb: int}>} */
    public function source(array $params = []): array
    {
        /** @var GetLessonsCompletudeOutput $result */
        $result = $this->useCaseBus->execute('wolf-memberships.get_lessons_completude', new GetLessonsCompletudeInput(
            campaignId: CampaignParam::id($params),
        ));

        return ['lessons' => $result->lessons];
    }
}
