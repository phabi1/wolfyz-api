<?php

namespace App\Test\Core\Helper;

use App\Core\Helper\NameHelper;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class NameHelperTest extends TestCase
{
    public static function firstnames(): array
    {
        return [
            ['john', 'John'],
            ['Jean marie', 'Jean Marie'],
            ['JEAN-MARIE', 'Jean-Marie'],
            ['MAËLLE', 'Maëlle'],
            ['élodie', 'Élodie'],
            ["d'ARTAGNAN", "D'artagnan"],
        ];
    }

    #[DataProvider('firstnames')]
    public function testFirstname(string $value, string $expected): void
    {
        $this->assertSame($expected, (new NameHelper())->firstname($value));
    }

    public function testLastname(): void
    {
        $this->assertSame('HÉLÈNE', (new NameHelper())->lastname('Hélène'));
        $this->assertSame('DE LUCCA', (new NameHelper())->lastname('de Lucca'));
    }
}
