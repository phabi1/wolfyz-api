<?php

namespace App\Event\Entity\Repository;

use App\Core\Entity\EntityRepository;
class ParticipantRepository extends EntityRepository implements ParticipantRepositoryInterface
{
    use EventRepositoryTrait;

    public function deleteByCheckoutId($checkoutId)
    {
        $this->db->delete($this->definition['table'], $this->db->expr()->eq('checkout_id', $checkoutId));
    }
}