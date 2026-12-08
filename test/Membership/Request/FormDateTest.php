<?php

namespace App\Test\Membership\Request;

use App\Membership\Request\FormDate;
use PHPUnit\Framework\TestCase;

class FormDateTest extends TestCase
{
    public function testFormDateToTimestamp(): void
    {
        $timestamp = FormDate::toTimestamp('2026-09-15');

        $this->assertSame(mktime(0, 0, 0, 9, 15, 2026), $timestamp);
        $this->assertSame('2026-09-15', date('Y-m-d', $timestamp));
    }

    public function testInvalidValuesGiveNull(): void
    {
        foreach (['', '2026-02-30', '15/09/2026', 'demain', null, 12] as $value) {
            $this->assertNull(FormDate::toTimestamp($value), var_export($value, true));
        }
    }
}
