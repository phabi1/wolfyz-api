<?php

declare(strict_types=1);

use Phinx\Migration\AbstractMigration;

/**
 * Phone of the payer of a registration (the seller of the checkout), shown
 * on the attendance list. Asked by the website form, read from an import.
 */
final class AddPhoneToEventCheckout extends AbstractMigration
{
    public function change(): void
    {
        $this->table('wolf_events_checkout')
            ->addColumn('seller_phone', 'string', ['limit' => 32, 'null' => true, 'after' => 'seller_email'])
            ->update();
    }
}
