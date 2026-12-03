<?php

namespace App\Test\Core\Helper;

use App\Core\Helper\PhoneHelper;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class PhoneHelperTest extends TestCase
{
    public static function phones(): array
    {
        return [
            ['06 12 34 56 78', '+33612345678'],
            ['06.12.34.56.78', '+33612345678'],
            ['+33 6 12 34 56 78', '+33612345678'],
            ['+33612345678', '+33612345678'],
            ['0033 6 12 34 56 78', '+33612345678'],
            ['33612345678', '+33612345678'],
            ['612345678', '+33612345678'],
            ['+44 20 7946 0958', '+442079460958'],
            ['  ', null],
            [null, null],
        ];
    }

    #[DataProvider('phones')]
    public function testSanitize(?string $value, ?string $expected): void
    {
        $this->assertSame($expected, (new PhoneHelper())->sanitize($value));
    }

    public function testSanitizedFrenchNumbersAreValid(): void
    {
        $helper = new PhoneHelper();
        $this->assertTrue($helper->isValid($helper->sanitize('+33 6 12 34 56 78')));
        $this->assertTrue($helper->isValid($helper->sanitize('06 12 34 56 78')));
        $this->assertFalse($helper->isValid($helper->sanitize('+44 20 7946 0958')));
    }
}
