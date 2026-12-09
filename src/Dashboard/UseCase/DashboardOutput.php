<?php

namespace App\Dashboard\UseCase;

/**
 * A dashboard as shown to a user (or its default layout): the widgets, whether
 * the user customized them, and the presets the user can add.
 */
final class DashboardOutput
{
    /**
     * @param list<array<string, mixed>> $widgets
     * @param list<array{preset: string, type: string, cols: int, rows: int, settings: array<string, mixed>, configurable: list<string>}> $catalog
     */
    public function __construct(
        public readonly string $name,
        public readonly array $widgets,
        public readonly bool $customized,
        public readonly array $catalog,
    ) {
    }

    /** @return array<string, mixed> */
    public function toArray(): array
    {
        return [
            'name' => $this->name,
            'widgets' => array_map(self::objectSettings(...), $this->widgets),
            'customized' => $this->customized,
            'catalog' => array_map(self::objectSettings(...), $this->catalog),
        ];
    }

    /**
     * Empty settings as a JSON object, not a list
     *
     * @param array<string, mixed> $item
     * @return array<string, mixed>
     */
    private static function objectSettings(array $item): array
    {
        $item['settings'] = ($item['settings'] ?? []) ?: new \stdClass();
        return $item;
    }
}
