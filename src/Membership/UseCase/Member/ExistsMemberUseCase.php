<?php

namespace App\Membership\UseCase\Member;

use App\Core\Entity\EntityManager;
use App\Core\UseCase\UseCaseInterface;
use App\Membership\Entity\Repository\MemberEntityRepository;
use App\Membership\Helper\MemberHelper;

/**
 * @implements UseCaseInterface<ExistsMemberInput, array{exists: bool, id: int|null, member: \stdClass|null, suggestions: array<mixed>}>
 */
class ExistsMemberUseCase implements UseCaseInterface
{
    private MemberEntityRepository $memberRepository;

    private MemberHelper $memberHelper;

    public function __construct(EntityManager $entityManager, MemberHelper $memberHelper)
    {
        $memberRepository = $entityManager->getRepository('wolf-memberships.member');
        if (!$memberRepository instanceof MemberEntityRepository) {
            throw new \RuntimeException('Expected repository of type MemberEntityRepository');
        }
        $this->memberRepository = $memberRepository;
        $this->memberHelper = $memberHelper;
    }

    public function execute(object $input)
    {
        $lastname = $input->lastname;
        $firstname = $input->firstname;
        $birthdate = $input->birthdate;

        if (!$lastname || !$firstname || !$birthdate) {
            throw new \InvalidArgumentException('Lastname, firstname and birthdate are required');
        }

        $hash = $this->memberHelper->generateHash($firstname, $lastname, $birthdate);

        $id = $this->memberRepository->existsHash($hash);
        $exists = $id > 0;

        $member = $exists ? $this->memberRepository->findById($id) : null;

        $suggestions = [];
        if (!$exists && $input->suggestions) {
            $suggestions = $this->memberRepository->findSuggestions($lastname, $firstname, $birthdate);
        }

        return ['exists' => $exists, 'id' => $id, 'member' => $member, 'suggestions' => $suggestions];
    }
}