<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Unit\Model\Check;

use Hryvinskyi\CookieConsent\Model\Check\AddressParts;
use Hryvinskyi\CookieConsent\Model\Check\CheckPages;
use Hryvinskyi\CookieConsent\Model\Check\CheckPagesInterface;
use Hryvinskyi\CookieConsent\Model\Check\Pages\HomePage;
use Hryvinskyi\CookieConsent\Model\Check\ReportReader;
use Hryvinskyi\CookieConsent\Test\Unit\Model\Check\Fake\StorefrontFake;
use PHPUnit\Framework\TestCase;

/**
 * The pages a run visits: the pool's paths under the store's base path, distinct, at most three
 */
class CheckPagesTest extends TestCase
{
    public function testThePoolsPathsAreJoinedToTheStoresBasePathAndCappedAtThree(): void
    {
        $project = new class implements CheckPagesInterface {
            public function paths(int $storeId): array
            {
                return ['/checkout/cart', 'no-slash', '/', '/sale.html', '/journal'];
            }
        };
        $pages = new CheckPages(
            new StorefrontFake('https://shop.example/de/'),
            new ReportReader(new AddressParts()),
            new AddressParts(),
            ['home' => new HomePage(), 'project' => $project]
        );

        self::assertSame(['/de/', '/de/checkout/cart', '/de/sale.html'], $pages->forStore(1));
    }

    public function testAnItemThatIsNoPageSourceFailsLoudly(): void
    {
        $pages = new CheckPages(
            new StorefrontFake(),
            new ReportReader(new AddressParts()),
            new AddressParts(),
            ['broken' => new \stdClass()]
        );

        $this->expectException(\LogicException::class);

        $pages->forStore(1);
    }
}
