<?php

namespace App\Membership\Controller;

use App\Core\Mvc\Controller\EntityController;
use App\Membership\UseCase\ImportMembersInput;
use App\Membership\UseCase\Member\ExistsMemberInput;
use App\Membership\UseCase\Member\ExistsMemberOutput;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;

class MemberController extends EntityController
{
    protected $entityName = 'wolf-memberships.member';

    /**
     * What the exists check sends of the member it found
     */
    private const EXISTS_MEMBER_FIELDS = ['id', 'firstname', 'lastname', 'birthdate'];

    public function existsAction(Request $request)
    {
        $lastname = $request->query->get('lastname');
        if (!$lastname) {
            return new JsonResponse(['error' => 'lastname_required', 'message' => 'Lastname parameter is required'], 400);
        }

        $firstname = $request->query->get('firstname');
        if (!$firstname) {
            return new JsonResponse(['error' => 'firstname_required', 'message' => 'Firstname parameter is required'], 400);
        }

        $birthdate = $request->query->get('birthdate');
        if (!$birthdate) {
            return new JsonResponse(['error' => 'birthdate_required', 'message' => 'Birthdate parameter is required'], 400);
        }

        // Check if valid format for birthdate
        if (!\DateTime::createFromFormat('Y-m-d', $birthdate)) {
            return new JsonResponse(['error' => 'invalid_birthdate', 'message' => 'Birthdate must be in YYYY-MM-DD format'], 400);
        }

        $suggestions = !!$request->query->get('suggestions');

        /** @var ExistsMemberOutput $output */
        $output = $this->useCaseBus('wolf-memberships.exists_member', new ExistsMemberInput(
            lastname: (string) $lastname,
            firstname: (string) $firstname,
            birthdate: (string) $birthdate,
            suggestions: $suggestions,
        ));

        // The member found is only shown to be picked, like the suggestions:
        // not its whole record (address, phone...)
        $member = $output->member
            ? (object) array_intersect_key((array) $output->member, array_flip(self::EXISTS_MEMBER_FIELDS))
            : null;

        return $this->serialize(new ExistsMemberOutput($output->exists, $output->id, $member, $output->suggestions));
    }

    /**
     * A member is sent without its subscriptions and wheel assignments,
     * which have their own endpoints.
     *
     * @param object $entity
     * @return array<string, mixed>
     */
    protected function serializeItem($entity)
    {
        $data = parent::serializeItem($entity);
        unset($data['subscriptions'], $data['wheel_assignments']);
        return $data;
    }

    public function importAction(Request $request)
    {
        $files = $request->files->all();
        if (empty($files['file'])) {
            return new JsonResponse(['error' => 'file_not_provided', 'message' => 'No file provided for import'], 400);
        }

        $log = $this->useCaseBus('wolf-memberships.import_members', new ImportMembersInput(
            file: $files['file']['tmp_name'],
        ));

        return [
            'success' => true,
            'log' => $this->serialize($log)
        ];
    }
}