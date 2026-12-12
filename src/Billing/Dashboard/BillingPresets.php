<?php

namespace App\Billing\Dashboard;

use App\Dashboard\Preset\PresetProviderInterface;

/** Presets of the billing on the campaign dashboard */
final class BillingPresets implements PresetProviderInterface
{
    public function presets(): array
    {
        return [
            'membership-campaign' => [
                'bank-amount' => ['type' => 'bank-amount', 'permissions' => ['billing.view'], 'cols' => 3, 'rows' => 2, 'settings' => ['source' => 'bank-amount']],
            ],
        ];
    }
}
