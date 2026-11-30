<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Unit\Model\Admin\Declaration;

use Hryvinskyi\CookieConsent\Model\Admin\Declaration\CategoryRowsPresenter;
use Hryvinskyi\CookieConsent\Model\Category\CategoryEditorRow;
use Hryvinskyi\CookieConsent\Model\Category\CategoryText;
use PHPUnit\Framework\TestCase;

/**
 * An editor row reaches the page as plain data: its typed texts, or null where none is typed
 */
class CategoryRowsPresenterTest extends TestCase
{
    public function testPresentsEveryFieldOfARow(): void
    {
        $row = new CategoryEditorRow(
            'partners',
            false,
            true,
            40,
            '',
            '',
            false,
            'Partners',
            'Our partners.',
            0,
            3,
            new CategoryText(0, 'Partners', 'Our partners.'),
            null
        );

        self::assertSame(
            [[
                'code' => 'partners',
                'essential' => false,
                'offered' => true,
                'sortOrder' => 40,
                'namePhrase' => '',
                'descriptionPhrase' => '',
                'defaultText' => ['name' => 'Partners', 'description' => 'Our partners.'],
                'storeText' => null,
                'ownText' => false,
                'fallback' => ['name' => 'Partners', 'description' => 'Our partners.'],
                'trackers' => 0,
                'rules' => 3,
            ]],
            (new CategoryRowsPresenter())->present([$row])
        );
    }

    public function testARowIsNamedByNoFewerThanZeroTrackersOrRules(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        new CategoryEditorRow('partners', false, true, 40, '', '', false, 'Partners', '', -1, 0);
    }
}
