<?php

namespace App\Membership\UseCase\Member;

use App\Core\Entity\EntityManager;
use App\Core\UseCase\UseCaseInterface;
use App\Membership\Entity\Repository\MemberEntityRepository;
use App\Membership\Helper\MemberHelper;

/**
 * @implements UseCaseInterface<ExistsMemberInput, ExistsMemberOutput>
 */
final class ExistsMemberUseCase implements UseCaseInterface
{
    private readonly MemberEntityRepository $memberRepository;

    public function __construct(EntityManager $entityManager, private readonly MemberHelper $memberHelper)
    {
        $memberRepository = $entityManager->getRepository('wolf-memberships.member');
        if (!$memberRepository instanceof MemberEntityRepository) {
            throw new \RuntimeException('Expected repository of type MemberEntityRepository');
        }
        $this->memberRepository = $memberRepository;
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

        return new ExistsMemberOutput($exists, $id, $member, $suggestions);
    }
}