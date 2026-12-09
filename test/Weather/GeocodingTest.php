<?php

declare(strict_types=1);

namespace App\Test\Weather;

use App\Weather\Geocoding;
use App\Weather\WeatherUnavailableException;
use PHPUnit\Framework\TestCase;

final class GeocodingTest extends TestCase
{
    private string $cacheDir;

    /** @var list<array<string, mixed>> */
    private array $queries = [];

    protected function setUp(): void
    {
        $this->cacheDir = sys_get_temp_dir() . '/geocoding-test-' . bin2hex(random_bytes(4));
    }

    protected function tearDown(): void
    {
        array_map('unlink', glob($this->cacheDir . '/*') ?: []);
        @rmdir($this->cacheDir);
    }

    private function geocoding(?\Throwable $failure = null): Geocoding
    {
        return new Geocoding($this->cacheDir, function (string $url, array $query) use ($failure): string {
            $this->queries[] = $query;
            if ($failure !== null) {
                throw $failure;
            }
            return (string) json_encode(['results' => [
                ['name' => 'Lyon', 'admin1' => 'Auvergne-Rhône-Alpes', 'country' => 'France', 'latitude' => 45.75, 'longitude' => 4.85],
                ['name' => 'Incomplete'],
            ]]);
        });
    }

    public function testPlacesMatchingTheName(): void
    {
        self::assertSame(
            [['name' => 'Lyon', 'region' => 'Auvergne-Rhône-Alpes', 'country' => 'France', 'latitude' => 45.75, 'longitude' => 4.85]],
            $this->geocoding()->search(' Lyon ')
        );
        self::assertSame('Lyon', $this->queries[0]['name']);
        self::assertSame('fr', $this->queries[0]['language']);
    }

    public function testCachedByName(): void
    {
        $geocoding = $this->geocoding();
        $geocoding->search('Lyon');
        $geocoding->search('LYON');

        self::assertCount(1, $this->queries);
    }

    public function testNameOfTwoCharactersAtLeast(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->geocoding()->search('L');
    }

    public function testUnavailable(): void
    {
        $this->expectException(WeatherUnavailableException::class);
        $this->geocoding(new \RuntimeException('timeout'))->search('Lyon');
    }
}
