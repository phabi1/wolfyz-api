<?php

declare(strict_types=1);

namespace App\Test\Dashboard;

use App\Dashboard\Catalog;
use PHPUnit\Framework\TestCase;

final class CatalogTest extends TestCase
{
    public function testDashboardsOfTheClub(): void
    {
        $catalog = new Catalog();

        self::assertFalse($catalog->has('home'));
        self::assertTrue($catalog->has('membership-campaign'));
        self::assertFalse($catalog->has('nope'));
    }

    public function testTypesLimitedToThePermissions(): void
    {
        $catalog = new Catalog();

        self::assertSame(['welcome'], array_keys($catalog->types('membership-campaign', [])));
        self::assertSame(['welcome', 'bank-amount'], array_keys($catalog->types('membership-campaign', ['billing.view'])));
        self::assertSame(
            ['total-requests', 'total-request-status', 'latest-requests', 'total-lessons', 'total-periods', 'lesson-completude', 'print-period', 'welcome'],
            array_keys($catalog->types('membership-campaign', ['membership.request.view']))
        );
        self::assertCount(12, $catalog->types('membership-campaign'));
    }
}
