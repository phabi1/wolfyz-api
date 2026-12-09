<?php

namespace App\Weather\Dashboard\Source;

use App\Dashboard\Source\SourceInterface;
use App\Dashboard\Source\SourceUnavailableException;
use GuzzleHttp\Client;

/**
 * Weather of a place (parameters latitude and longitude) from Open-Meteo
 * (free, no key): current temperature, weather code (WMO) and wind, and the
 * next 3 days. Cached by place for 30 minutes; the last cached weather is
 * served when Open-Meteo cannot be reached.
 */
class WeatherSource implements SourceInterface
{
    private const URL = 'https://api.open-meteo.com/v1/forecast';
    private const TTL = 1800;

    /** @var callable(string, array<string, mixed>): string */
    private $fetcher;

    /**
     * @param callable(string, array<string, mixed>): string|null $fetcher returns the body for the URL and query (tests)
     */
    public function __construct(private readonly string $cacheDir, ?callable $fetcher = null)
    {
        $this->fetcher = $fetcher ?? static fn (string $url, array $query): string => (string) (new Client(['timeout' => 5]))
            ->get($url, ['query' => $query])
            ->getBody();
    }

    /**
     * @return array{current: array{temperature: float, weather_code: int, wind_speed: float}, daily: list<array{date: string, weather_code: int, min: float, max: float}>}
     */
    public function source(array $params = []): array
    {
        $latitude = self::coordinate($params['latitude'] ?? null, 90);
        $longitude = self::coordinate($params['longitude'] ?? null, 180);
        if ($latitude === null || $longitude === null) {
            throw new \InvalidArgumentException('The latitude and longitude parameters are required.');
        }

        // About 1 km: nearby places share the cache
        $file = sprintf('%s/%.2f_%.2f.json', $this->cacheDir, $latitude, $longitude);
        $cached = is_file($file) ? json_decode((string) file_get_contents($file), true) : null;
        if (is_array($cached) && time() - filemtime($file) < self::TTL) {
            return $cached;
        }

        try {
            $weather = self::parse(($this->fetcher)(self::URL, [
                'latitude' => round($latitude, 2),
                'longitude' => round($longitude, 2),
                'current' => 'temperature_2m,weather_code,wind_speed_10m',
                'daily' => 'weather_code,temperature_2m_max,temperature_2m_min',
                'timezone' => 'Europe/Paris',
                'forecast_days' => 3,
            ]));
        } catch (\Throwable $e) {
            error_log('Weather source: ' . $e->getMessage());
            if (is_array($cached)) {
                return $cached;
            }
            throw new SourceUnavailableException('The weather cannot be read for now.', 0, $e);
        }

        if (!is_dir($this->cacheDir)) {
            @mkdir($this->cacheDir, 0775, true);
        }
        @file_put_contents($file, json_encode($weather), LOCK_EX);

        return $weather;
    }

    private static function coordinate(mixed $value, int $max): ?float
    {
        $value = filter_var($value, FILTER_VALIDATE_FLOAT);
        return $value !== false && abs($value) <= $max ? $value : null;
    }

    /**
     * @return array{current: array{temperature: float, weather_code: int, wind_speed: float}, daily: list<array{date: string, weather_code: int, min: float, max: float}>}
     */
    private static function parse(string $body): array
    {
        $data = json_decode($body, true);
        $current = is_array($data) ? ($data['current'] ?? null) : null;
        $daily = is_array($data) ? ($data['daily'] ?? null) : null;
        if (!is_array($current) || !is_array($daily) || !is_array($daily['time'] ?? null)) {
            throw new \UnexpectedValueException('Unexpected answer of Open-Meteo.');
        }

        $days = [];
        foreach ($daily['time'] as $index => $date) {
            $days[] = [
                'date' => (string) $date,
                'weather_code' => (int) ($daily['weather_code'][$index] ?? 0),
                'min' => (float) ($daily['temperature_2m_min'][$index] ?? 0),
                'max' => (float) ($daily['temperature_2m_max'][$index] ?? 0),
            ];
        }

        return [
            'current' => [
                'temperature' => (float) ($current['temperature_2m'] ?? 0),
                'weather_code' => (int) ($current['weather_code'] ?? 0),
                'wind_speed' => (float) ($current['wind_speed_10m'] ?? 0),
            ],
            'daily' => $days,
        ];
    }
}
