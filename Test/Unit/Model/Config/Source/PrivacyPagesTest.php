<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Unit\Model\Config\Source;

use Hryvinskyi\CookieConsent\Model\Config\Source\PrivacyPages;
use Magento\Framework\Data\OptionSourceInterface;
use PHPUnit\Framework\TestCase;

/**
 * The privacy policy page is chosen among the platform's page options, after an empty option for no link
 */
class PrivacyPagesTest extends TestCase
{
    public function testNoLinkComesFirstThenThePlatformsPageOptions(): void
    {
        $pages = $this->createMock(OptionSourceInterface::class);
        $pages->method('toOptionArray')->willReturn([
            ['value' => 'privacy-policy-cookie-restriction-mode', 'label' => 'Privacy Policy'],
            ['value' => 'home|2', 'label' => 'Home'],
            'not an option',
        ]);

        self::assertSame(
            [
                ['', 'No link'],
                ['privacy-policy-cookie-restriction-mode', 'Privacy Policy'],
                ['home|2', 'Home'],
            ],
            OptionList::pairs(new PrivacyPages($pages))
        );
    }
}
