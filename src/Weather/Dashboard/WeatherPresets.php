<?php

namespace App\Weather\Dashboard;

use App\Dashboard\Preset\PresetProviderInterface;

/**
 * Presets of the weather: the weather of a place (source weather, see
 * App\Weather\Dashboard\Source\WeatherSource), chosen in its settings
 */
final class WeatherPresets implements PresetProviderInterface
{
    public function presets(): array
    {
        return [
            'membership-campaign' => [
                'weather' => ['type' => 'weather', 'permissions' => [], 'cols' => 3, 'rows' => 2, 'settings' => ['source' => 'weather', 'location' => '', 'latitude' => null, 'longitude' => null], 'configurable' => ['location', 'latitude', 'longitude']],
            ],
        ];
    }
}
