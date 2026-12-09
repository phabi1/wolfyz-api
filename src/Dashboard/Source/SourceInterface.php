<?php

namespace App\Dashboard\Source;

/**
 * Data of a dashboard widget, served by /dashboards/sources/{source}. Tagged
 * "dashboard.source" with its name; the presets reading it (settings.source)
 * give the permissions to read it (see Catalog::sourcePermissions).
 */
interface SourceInterface
{
    /**
     * @param array<string, mixed> $params query parameters of the request
     */
    public function source(array $params = []): mixed;
}
