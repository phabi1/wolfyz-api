<?php

declare(strict_types=1);

use Phinx\Migration\AbstractMigration;

/**
 * Payment methods offered when registering to an event, as JSON:
 * [{"id": "...", "title": "...", "type": "credit_card|credit_card_x|bank_transfer|check",
 *   "options": {"periods": ["YYYY-MM-DD", ...]}}]
 * Same format as the payment_methods setting of a membership campaign.
 */
final class AddPaymentMethodsToEvent extends AbstractMigration
{
    public function change(): void
    {
        $this->table('wolf_events_event')
            ->addColumn('payment_methods', 'text', ['null' => true, 'after' => 'participant_max'])
            ->update();
    }
}
