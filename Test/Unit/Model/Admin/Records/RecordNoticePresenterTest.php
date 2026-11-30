<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Unit\Model\Admin\Records;

use Hryvinskyi\CookieConsent\Api\RecordKeepingInterface;
use Hryvinskyi\CookieConsent\Model\Admin\Records\RecordNoticePresenter;
use Hryvinskyi\CookieConsent\Test\Unit\Model\Admin\Records\Fake\OptionsFake;
use Hryvinskyi\CookieConsent\Test\Unit\Model\Admin\Records\Fake\RecordKeepingFake;
use Hryvinskyi\CookieConsent\Test\Unit\ViewModel\Admin\Fake\StoreViewsFake;
use PHPUnit\Framework\TestCase;

/**
 * The notice under the list says how long a record is kept — as the setting offers the period, else in days — what
 * is kept of the visitor's address for every store view and for each, and whether the user agent is kept
 */
class RecordNoticePresenterTest extends TestCase
{
    private const VIEWS = [
        ['id' => 1, 'name' => 'English', 'website' => 'Main Website', 'locale' => 'en_GB'],
        ['id' => 2, 'name' => 'Deutsch', 'website' => 'Main Website', 'locale' => 'de_DE'],
        ['id' => 3, 'name' => 'Trade', 'website' => 'Wholesale', 'locale' => 'en_GB'],
    ];

    /** The setting writes some values as numbers and some as texts. */
    private const OFFERED = [
        ['value' => 400, 'label' => '13 months'],
        ['value' => '730', 'label' => '24 months'],
        ['value' => '1095', 'label' => '36 months'],
    ];

    public function testTheStoreViewsAgreeAsTheContractWritesIt(): void
    {
        $notice = $this->presenter(new RecordKeepingFake(730, [], RecordKeepingInterface::ADDRESS_NOTHING))->notice();

        self::assertSame(RecordsFixture::at('notice'), $notice);
    }

    public function testStoreViewsThatDifferAreEachNamedAndEveryStoreViewHasNone(): void
    {
        $keeping = new RecordKeepingFake(
            400,
            [
                1 => RecordKeepingInterface::ADDRESS_ANONYMISED,
                2 => RecordKeepingInterface::ADDRESS_NOTHING,
                3 => RecordKeepingInterface::ADDRESS_NOTHING,
            ],
            null,
            false
        );

        self::assertSame(
            [
                'retentionDays' => 400,
                'retentionPeriod' => '13 months',
                'address' => [
                    'all' => null,
                    'stores' => [
                        ['id' => 1, 'mode' => 'anonymised'],
                        ['id' => 2, 'mode' => 'nothing'],
                        ['id' => 3, 'mode' => 'nothing'],
                    ],
                ],
                'userAgent' => false,
            ],
            $this->presenter($keeping)->notice()
        );
    }

    public function testARetentionTheSettingDoesNotOfferHasNoPeriodAndIsWordedInDaysByThePage(): void
    {
        $notice = $this->presenter(new RecordKeepingFake(45, [], RecordKeepingInterface::ADDRESS_NOTHING))->notice();

        self::assertSame(45, $notice['retentionDays']);
        self::assertNull($notice['retentionPeriod']);
    }

    private function presenter(RecordKeepingInterface $keeping): RecordNoticePresenter
    {
        return new RecordNoticePresenter($keeping, new StoreViewsFake(self::VIEWS), new OptionsFake(self::OFFERED));
    }
}
