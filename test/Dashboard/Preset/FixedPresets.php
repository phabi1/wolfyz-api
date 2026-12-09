<?php

declare(strict_types=1);

namespace App\Test\Dashboard\Preset;

use App\Dashboard\Preset\PresetProviderInterface;

/**
 * Presets given to the test
 *
 * @phpstan-import-type Preset from PresetProviderInterface
 */
final class FixedPresets implements PresetProviderInterface
{
    /** @param array<string, array<string, Preset>> $presets */
    public function __construct(private readonly array $presets)
    {
    }

    public function presets(): array
    {
        return $this->presets;
    }
}
