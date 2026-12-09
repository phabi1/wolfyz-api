<?php

namespace App\Dashboard\Preset;

/**
 * Presets a module adds to the dashboards of the club (service tagged
 * "dashboard.presets", aggregated by App\Dashboard\Catalog).
 *
 * A preset is a widget type of the club with its settings (the inputs of the
 * widget component), the permissions needed to see it (any of them, none =
 * every user) and its default size. A preset reading a source
 * (settings.source, see /dashboards/sources) grants that source to the users
 * who can see it. The settings a user may change on their widgets are listed
in configurable (none by default: the widget is then not configurable). Texts are shown as is: the club is in French.
 *
 * @phpstan-type Preset array{type: string, permissions: string[], cols: int, rows: int, settings: array<string, mixed>, configurable?: list<string>}
 */
interface PresetProviderInterface
{
    /**
     * The presets of the module, by dashboard then by name (unique in the
     * dashboard)
     *
     * @return array<string, array<string, Preset>>
     */
    public function presets(): array;
}
