<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Unit\Model\Guard;

use Hryvinskyi\CookieConsent\Model\Guard\UnknownCategoryOptions;
use Magento\Framework\Data\OptionSourceInterface;
use Magento\Framework\Phrase;
use PHPUnit\Framework\TestCase;

/**
 * The setting's options: first the empty one that leaves the choice to the default rule, then every category of
 * the list it is given, stored by code
 */
class UnknownCategoryOptionsTest extends TestCase
{
    public function testTheEmptyOptionComesFirstThenEveryCategoryByItsCode(): void
    {
        $categories = new class implements OptionSourceInterface {
            /**
             * @return list<array<string, mixed>|string>
             */
            public function toOptionArray(): array
            {
                return [
                    ['value' => 'necessary', 'label' => 'Necessary'],
                    ['value' => 'statistics', 'label' => new Phrase('Statistics')],
                    ['value' => 'old', 'label' => 'Old (inactive)'],
                    ['value' => 'nameless'],
                    ['value' => ''],
                    ['label' => 'No value'],
                    'not an option',
                ];
            }
        };

        $options = (new UnknownCategoryOptions($categories))->toOptionArray();

        self::assertSame('', $options[0]['value']);
        self::assertNotSame('', $options[0]['label']);
        self::assertSame(
            [
                ['value' => 'necessary', 'label' => 'Necessary'],
                ['value' => 'statistics', 'label' => 'Statistics'],
                ['value' => 'old', 'label' => 'Old (inactive)'],
                ['value' => 'nameless', 'label' => ''],
            ],
            array_slice($options, 1)
        );
    }
}
