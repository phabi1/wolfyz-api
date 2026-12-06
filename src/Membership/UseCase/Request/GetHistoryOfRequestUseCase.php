<?php

namespace App\Membership\UseCase\Request;

use App\Core\Entity\EntityManager;
use App\Core\Entity\EntityRepositoryInterface;
use App\Core\UseCase\UseCaseInterface;

/**
 * @implements UseCaseInterface<GetHistoryOfRequestInput, GetHistoryOfRequestOutput>
 */
final class GetHistoryOfRequestUseCase implements UseCaseInterface
{
    private readonly EntityRepositoryInterface $requestLogRepository;

    public function __construct(EntityManager $entityManager)
    {
        $this->requestLogRepository = $entityManager->getRepository('wolf-memberships.request_log');
    }

    public function execute(object $input): GetHistoryOfRequestOutput
    {
        $results = $this->requestLogRepository->find([
            'request_id' => ['eq' => $input->requestId],
        ]);

        $userIds = array_unique(array_map(function ($item) {
            return $item->changed_by;
        }, $results));

        $users = $this->getUsers($userIds);

        foreach ($results as $item) {
            $user = isset($users[$item->changed_by]) ? $users[$item->changed_by] : null;
            if ($user) {
                $item->changed_by = [
                    'id' => $user->ID,
                    'display_name' => $user->display_name,
                    'user_email' => $user->user_email,
                ];
            } else {
                $item->changed_by = null;
            }
        }

        return new GetHistoryOfRequestOutput(array_values($results));
    }

    protected function getUsers($ids) {
        return [];
    }
}