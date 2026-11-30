<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Integration\Model\Config\Source;

use Hryvinskyi\CookieConsent\Api\CategoryRepositoryInterface;
use Hryvinskyi\CookieConsent\Model\Config\Source\Categories;
use Magento\TestFramework\Fixture\AppArea;
use Magento\TestFramework\Fixture\DbIsolation;
use Magento\TestFramework\Helper\Bootstrap;
use PHPUnit\Framework\TestCase;

/**
 * A setting that names a category offers every category by code, labelled for the person configuring
 */
class CategoriesTest extends TestCase
{
    #[AppArea('adminhtml')]
    #[DbIsolation(true)]
    public function testEveryCategoryIsOfferedByCodeWithItsLabel(): void
    {
        $repository = Bootstrap::getObjectManager()->get(CategoryRepositoryInterface::class);
        self::assertInstanceOf(CategoryRepositoryInterface::class, $repository);
        $repository->save($repository->getByCode('marketing')->setActive(false));
        $repository->save($repository->getByCode('statistics')->setText(0, 'Usage statistics', ''));

        $source = Bootstrap::getObjectManager()->create(Categories::class);
        self::assertInstanceOf(Categories::class, $source);

        self::assertSame(
            [
                ['value' => 'necessary', 'label' => 'Necessary'],
                ['value' => 'preferences', 'label' => 'Preferences'],
                ['value' => 'statistics', 'label' => 'Usage statistics'],
                ['value' => 'marketing', 'label' => 'Marketing (inactive)'],
            ],
            $source->toOptionArray()
        );
    }
}
