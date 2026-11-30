<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Integration\Model\Runtime\Optional;

use Hryvinskyi\CookieConsent\Api\CategoryRepositoryInterface;
use Hryvinskyi\CookieConsent\Model\Config\NativeSignalSettings;
use Hryvinskyi\CookieConsent\Model\Runtime\Native\NonEssentialCategories;
use Magento\Config\Model\Config\Structure;
use Magento\Config\Model\Config\Structure\Element\Field;
use Magento\TestFramework\Fixture\AppArea;
use Magento\TestFramework\Fixture\DbIsolation;
use Magento\TestFramework\Helper\Bootstrap;
use PHPUnit\Framework\TestCase;

/**
 * The native signal's category setting, read the way the configuration page reads it: a multiselect that may be
 * saved empty and offers the store's non-essential categories by code, never the essential one
 */
#[AppArea('adminhtml')]
#[DbIsolation(true)]
class NativeRestrictionPartCategoriesTest extends TestCase
{
    public function testTheSettingOffersEveryNonEssentialCategoryByCodeAndNotTheEssentialOne(): void
    {
        $field = $this->field();
        $codes = [];
        foreach ($field->getOptions() as $option) {
            self::assertIsArray($option);
            $codes[] = $option['value'] ?? null;
        }

        self::assertSame('multiselect', $field->getType());
        self::assertTrue($field->canBeEmpty());
        self::assertSame(['preferences', 'statistics', 'marketing'], $codes);
    }

    public function testTheLabelsAreTheCategoryListsAndAnInactiveCategoryIsMarked(): void
    {
        $repository = Bootstrap::getObjectManager()->get(CategoryRepositoryInterface::class);
        self::assertInstanceOf(CategoryRepositoryInterface::class, $repository);
        $repository->save($repository->getByCode('marketing')->setActive(false));
        $repository->save($repository->getByCode('statistics')->setText(0, 'Usage statistics', ''));

        $source = Bootstrap::getObjectManager()->create(NonEssentialCategories::class);
        self::assertInstanceOf(NonEssentialCategories::class, $source);

        self::assertSame(
            [
                ['value' => 'preferences', 'label' => 'Preferences'],
                ['value' => 'statistics', 'label' => 'Usage statistics'],
                ['value' => 'marketing', 'label' => 'Marketing (inactive)'],
            ],
            $source->toOptionArray()
        );
    }

    private function field(): Field
    {
        $structure = Bootstrap::getObjectManager()->get(Structure::class);
        self::assertInstanceOf(Structure::class, $structure);
        $field = $structure->getElementByConfigPath(NativeSignalSettings::XML_PATH_CATEGORIES);
        self::assertInstanceOf(Field::class, $field);

        return $field;
    }
}
