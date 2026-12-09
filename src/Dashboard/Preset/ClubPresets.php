<?php

namespace App\Dashboard\Preset;

use App\Membership\Dashboard\MembershipPresets;

/** Presets of the club itself: welcome and link to the website */
final class ClubPresets implements PresetProviderInterface
{
    public function presets(): array
    {
        return [
            'membership-campaign' => [
                'welcome' => ['type' => 'welcome', 'permissions' => [], 'cols' => 12, 'rows' => 1, 'settings' => []],
                'cta-website' => ['type' => 'call-to-action', 'permissions' => [], 'cols' => 3, 'rows' => 1, 'settings' => ['label' => 'Site du club', 'icon' => 'public', 'url' => 'https://v2.rollerlesloups.fr'], 'configurable' => MembershipPresets::CALL_TO_ACTION],
            ],
        ];
    }
}
