<?php

namespace App\Weather;

use GuzzleHttp\Client;

/**
 * Places matching a name, from the geocoding of Open-Meteo (free, no key):
 * to set the place of the weather. Cached by name for a day.
 */
class Geocoding
{
    private const URL = 'https://geocoding-api.open-meteo.com/v1/search';
    private const TTL = 86400;
    public const MAX_RESULTS = 8;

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
     * @return list<array{name: string, region: string, country: string, latitude: float, longitude: float}>
     */
    public function search(string $name): array
    {
        $name = trim($name);
        if (mb_strlen($name) < 2 || mb_strlen($name) > 100) {
            throw new \InvalidArgumentException('The name must have 2 to 100 characters.');
        }

        $file = $this->cacheDir . '/' . md5(mb_strtolower($name)) . '.json';
        if (is_file($file) && time() - filemtime($file) < self::TTL) {
            $cached = json_decode((string) file_get_contents($file), true);
            if (is_array($cached)) {
                return $cached;
            }
        }

        try {
            $body = ($this->fetcher)(self::URL, ['name' => $name, 'count' => self::MAX_RESULTS, 'language' => 'fr', 'format' => 'json']);
        } catch (\Throwable $e) {
            error_log('Geocoding: ' . $e->getMessage());
            throw new WeatherUnavailableException('The places cannot be searched for now.', 0, $e);
        }
        $data = json_decode($body, true);
        $places = [];
        foreach (is_array($data) && is_array($data['results'] ?? null) ? $data['results'] : [] as $result) {
            if (!is_array($result) || !isset($result['name'], $result['latitude'], $result['longitude'])) {
                continue;
            }
            $places[] = [
                'name' => (string) $result['name'],
                'region' => (string) ($result['admin1'] ?? ''),
                'country' => (string) ($result['country'] ?? ''),
                'latitude' => (float) $result['latitude'],
                'longitude' => (float) $result['longitude'],
            ];
        }

        if (!is_dir($this->cacheDir)) {
            @mkdir($this->cacheDir, 0775, true);
        }
        @file_put_contents($file, json_encode($places), LOCK_EX);

        return $places;
    }
}
