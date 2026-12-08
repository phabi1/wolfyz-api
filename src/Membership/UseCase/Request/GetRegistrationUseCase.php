<?php

namespace App\Membership\UseCase\Request;

use App\Core\Entity\Exception\EntityNotFoundException;
use App\Core\Entity\EntityRepositoryInterface;
use App\Core\UseCase\UseCaseInterface;
use App\Core\Entity\EntityManager;
use App\Membership\Entity\Repository\SessionEntityRepositoryInterface;

/**
 * @implements UseCaseInterface<GetRegistrationInput, GetRegistrationOutput>
 */
final class GetRegistrationUseCase implements UseCaseInterface
{
    private readonly EntityRepositoryInterface $campaignRepository;

    private readonly EntityRepositoryInterface $lessonRepository;

    private readonly SessionEntityRepositoryInterface $sessionRepository;

    private readonly EntityRepositoryInterface $requestRepository;

    public function __construct(EntityManager $entityManager)
    {
        $this->campaignRepository = $entityManager->getRepository('wolf-memberships.campaign');
        $this->lessonRepository = $entityManager->getRepository('wolf-memberships.lesson');
        $sessionRepository = $entityManager->getRepository('wolf-memberships.session');
        if (!$sessionRepository instanceof SessionEntityRepositoryInterface) {
            throw new \RuntimeException('Session repository must implement SessionEntityRepositoryInterface');
        }
        $this->sessionRepository = $sessionRepository;
        $this->requestRepository = $entityManager->getRepository('wolf-memberships.request');
    }

    public function execute(object $input): GetRegistrationOutput
    {
        $campaignId = $input->campaignId;
        if (!$campaignId) {
            throw new \InvalidArgumentException('Campaign ID is required.');
        }

        $campaign = $this->campaignRepository->findById($campaignId);

        if (!$campaign) {
            throw new EntityNotFoundException('wolf-memberships.campaign', 'Campaign not found.');
        }

        $lessons = $this->lessonRepository->find(['campaign_id' => ['eq' => $campaignId]]);

        $this->calculateCompletude($lessons);

        if (!empty($input->requestId)) {
            $token = $input->token;
            if (!$token) {
                throw new \InvalidArgumentException('Token is required for request retrieval.');
            }

            $request = $this->requestRepository->findById($input->requestId);
            if (!$request) {
                throw new \Exception('Request not found.');
            }

            if ($request->token !== $token) {
                throw new \Exception('Invalid token for the request.');
            }

            return new GetRegistrationOutput(
                registrationStart: $campaign->registration_start,
                registrationEnd: $campaign->registration_end,
                lessons: $lessons,
                hasRequest: true,
                request: $request->data,
                discount: $request->discount_amount ?? 0,
            );
        }

        return new GetRegistrationOutput(
            registrationStart: $campaign->registration_start,
            registrationEnd: $campaign->registration_end,
            lessons: $lessons,
        );

    }

    private function calculateCompletude(array &$lessons): void
    {
        $lessonIds = array_map(fn($lesson) => $lesson->id, $lessons);
        $sessionCounts = $this->sessionRepository->countByLessons($lessonIds);

        foreach ($lessons as &$lesson) {
            $lesson->participant_nb = $sessionCounts[$lesson->id] ?? 0;
        }
    }
}