<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Unit\Model\Runtime\Optional;

use Hryvinskyi\CookieConsent\Model\Runtime\Native\NonEssentialCategories;
use Hryvinskyi\CookieConsent\Test\Unit\Fake\CategoryFake;
use Hryvinskyi\CookieConsent\Test\Unit\Fake\CategoryRepositoryFake;
use Magento\Framework\Data\OptionSourceInterface;
use PHPUnit\Framework\TestCase;

/**
 * The setting lists the categories a visitor may refuse: every option of the full category list except the
 * essential category, with the full list's labels and codes as values
 */
class NativeRestrictionPartCategoriesTest extends TestCase
{
    public function testTheEssentialCategoryIsLeftOutAndTheRestKeepTheirLabelsAndOrder(): void
    {
        $source = $this->source([
            ['value' => 'marketing', 'label' => 'Marketing'],
            ['value' => 'necessary', 'label' => 'Strictly necessary'],
            ['value' => 'statistics', 'label' => 'Statistics (inactive)'],
        ]);
        $repository = new CategoryRepositoryFake([
            new CategoryFake('marketing', false),
            new CategoryFake('necessary', true),
            new CategoryFake('statistics', false),
        ]);

        self::assertSame(
            [
                ['value' => 'marketing', 'label' => 'Marketing'],
                ['value' => 'statistics', 'label' => 'Statistics (inactive)'],
            ],
            (new NonEssentialCategories($source, $repository))->toOptionArray()
        );
    }

    public function testACategoryTheRepositoryDoesNotKnowIsListed(): void
    {
        $source = $this->source([['value' => 'extra', 'label' => 'Extra']]);

        self::assertSame(
            [['value' => 'extra', 'label' => 'Extra']],
            (new NonEssentialCategories($source, new CategoryRepositoryFake([])))->toOptionArray()
        );
    }

    /**
     * @param list<array{value: string, label: string}> $options
     */
    private function source(array $options): OptionSourceInterface
    {
        return new class ($options) implements OptionSourceInterface {
            /**
             * @param list<array{value: string, label: string}> $options
             */
            public function __construct(private readonly array $options)
            {
            }

            /**
             * @return list<array{value: string, label: string}>
             */
            public function toOptionArray()
            {
                return $this->options;
            }
        };
    }
}
