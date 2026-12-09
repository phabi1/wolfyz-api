<?php

declare(strict_types=1);

namespace App\Test\Weather\Dashboard\Source;

use App\Dashboard\Source\SourceUnavailableException;
use App\Weather\Dashboard\Source\WeatherSource;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class WeatherSourceTest extends TestCase
{
    private string $cacheDir;

    /** @var list<array<string, mixed>> */
    private array $queries = [];

    protected function setUp(): void
    {
        $this->cacheDir = sys_get_temp_dir() . '/weather-test-' . bin2hex(random_bytes(4));
    }

    protected function tearDown(): void
    {
        array_map('unlink', glob($this->cacheDir . '/*') ?: []);
        @rmdir($this->cacheDir);
    }

    private const ANSWER = [
        'current' => ['temperature_2m' => 12.4, 'weather_code' => 3, 'wind_speed_10m' => 14.2],
        'daily' => [
            'time' => ['2026-12-09', '2026-12-10'],
            'weather_code' => [3, 61],
            'temperature_2m_max' => [13.1, 10.0],
            'temperature_2m_min' => [5.2, 4.8],
        ],
    ];

    private function source(?\Throwable $failure = null): WeatherSource
    {
        return new WeatherSource($this->cacheDir, function (string $url, array $query) use ($failure): string {
            $this->queries[] = $query;
            if ($failure !== null) {
                throw $failure;
            }
            return (string) json_encode(self::ANSWER);
        });
    }

    public function testWeatherOfThePlace(): void
    {
        $weather = $this->source()->source(['latitude' => '48.8566', 'longitude' => '2.3522']);

        self::assertSame(['temperature' => 12.4, 'weather_code' => 3, 'wind_speed' => 14.2], $weather['current']);
        self::assertSame([
            ['date' => '2026-12-09', 'weather_code' => 3, 'min' => 5.2, 'max' => 13.1],
            ['date' => '2026-12-10', 'weather_code' => 61, 'min' => 4.8, 'max' => 10.0],
        ], $weather['daily']);
        self::assertSame(48.86, $this->queries[0]['latitude']);
        self::assertSame(2.35, $this->queries[0]['longitude']);
    }

    public function testCachedByPlace(): void
    {
        $source = $this->source();
        $source->source(['latitude' => '48.8566', 'longitude' => '2.3522']);
        $source->source(['latitude' => '48.857', 'longitude' => '2.352']);

        self::assertCount(1, $this->queries);
    }

    public function testLastWeatherWhenOpenMeteoFails(): void
    {
        $this->source()->source(['latitude' => '48.85', 'longitude' => '2.35']);
        touch($this->cacheDir . '/48.85_2.35.json', time() - 3600);

        $weather = $this->source(new \RuntimeException('timeout'))->source(['latitude' => '48.85', 'longitude' => '2.35']);
        self::assertSame(12.4, $weather['current']['temperature']);
    }

    public function testUnavailableWithoutCache(): void
    {
        $this->expectException(SourceUnavailableException::class);
        $this->source(new \RuntimeException('timeout'))->source(['latitude' => '48.85', 'longitude' => '2.35']);
    }

    /** @return array<string, array{0: array<string, mixed>}> */
    public static function invalidPlaces(): array
    {
        return [
            'none' => [[]],
            'empty' => [['latitude' => '', 'longitude' => '']],
            'not a number' => [['latitude' => 'abc', 'longitude' => '2']],
            'out of range' => [['latitude' => '91', 'longitude' => '2']],
        ];
    }

    #[DataProvider('invalidPlaces')]
    public function testPlaceRequired(array $params): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->source()->source($params);
    }
}
