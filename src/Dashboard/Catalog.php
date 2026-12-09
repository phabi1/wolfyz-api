<?php

namespace App\Dashboard;

use App\Dashboard\Preset\PresetProviderInterface;

/**
 * What each dashboard of the club can show: the presets the modules provide
 * (PresetProviderInterface, services tagged "dashboard.presets"). A widget
 * always comes from a preset, the club never handles a bare type; the widget
 * types are rendered by the club (provideDashboardWidgets of each page): a
 * new type needs both.
 *
 * @phpstan-import-type Preset from PresetProviderInterface
 */
final class Catalog
{
    /** @var array<string, array<string, Preset>>|null presets by dashboard */
    private ?array $dashboards = null;

    /**
     * @param iterable<PresetProviderInterface> $providers
     */
    public function __construct(private readonly iterable $providers)
    {
    }

    public function has(string $dashboard): bool
    {
        return isset($this->all()[$dashboard]);
    }

    /**
     * The presets of the dashboard, limited to the given permissions (null: all)
     *
     * @param string[]|null $permissions
     * @return array<string, Preset>
     */
    public function presets(string $dashboard, ?array $permissions = null): array
    {
        $presets = $this->all()[$dashboard] ?? [];
        if ($permissions === null) {
            return $presets;
        }
        return array_filter($presets, fn (array $preset) => self::allowed($preset, $permissions));
    }

    /**
     * The permissions giving access to a source: those of the presets reading
     * it, in every dashboard (an empty list: every user). Null when no preset
     * reads it.
     *
     * @return string[]|null
     */
    public function sourcePermissions(string $source): ?array
    {
        $permissions = null;
        foreach ($this->all() as $presets) {
            foreach ($presets as $preset) {
                if (($preset['settings']['source'] ?? null) !== $source) {
                    continue;
                }
                if ($preset['permissions'] === []) {
                    return [];
                }
                $permissions = array_values(array_unique([...$permissions ?? [], ...$preset['permissions']]));
            }
        }
        return $permissions;
    }

    /**
     * @param Preset $preset
     * @param string[] $permissions
     */
    private static function allowed(array $preset, array $permissions): bool
    {
        return $preset['permissions'] === [] || array_intersect($preset['permissions'], $permissions) !== [];
    }

    /**
     * The presets of every provider, by dashboard (collected once)
     *
     * @return array<string, array<string, Preset>>
     */
    private function all(): array
    {
        if ($this->dashboards !== null) {
            return $this->dashboards;
        }

        $dashboards = [];
        foreach ($this->providers as $provider) {
            foreach ($provider->presets() as $dashboard => $presets) {
                foreach ($presets as $name => $preset) {
                    if (isset($dashboards[$dashboard][$name])) {
                        throw new \LogicException(sprintf(
                            'Dashboard "%s": preset "%s" provided twice (%s).',
                            $dashboard,
                            $name,
                            $provider::class
                        ));
                    }
                    $dashboards[$dashboard][$name] = $preset;
                }
            }
        }
        return $this->dashboards = $dashboards;
    }
}
