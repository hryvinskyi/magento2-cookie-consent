<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Unit\ViewModel;

use Hryvinskyi\CookieConsent\Api\Data\ConsentModel;
use Hryvinskyi\CookieConsent\Api\Data\PolicyCategoryInterface;
use Hryvinskyi\CookieConsent\Test\Unit\Fake\PolicyCategoryFactoryFake;
use Hryvinskyi\CookieConsent\Test\Unit\Fake\PolicyFactoryFake;
use Hryvinskyi\CookieConsent\Test\Unit\Fake\RequestFake;
use Hryvinskyi\CookieConsent\Test\Unit\Fake\StorefrontPolicyFake;
use Hryvinskyi\CookieConsent\ViewModel\EmbedPlaceholder;
use Magento\Framework\Escaper;
use Magento\Framework\View\Element\Block\ArgumentInterface;
use PHPUnit\Framework\TestCase;

/**
 * The view model of the embed placeholder's template hands over the current store's categories in its order, read
 * for the current store, and the escaper it was given
 */
class EmbedPlaceholderTest extends TestCase
{
    public function testTheCategoriesAreTheCurrentStoresPolicyInItsOrder(): void
    {
        $categories = new PolicyCategoryFactoryFake();
        $policies = new StorefrontPolicyFake((new PolicyFactoryFake())->create(ConsentModel::OptIn, 2, 31536000, [
            $categories->create('necessary', true, 'Necessary', ''),
            $categories->create('marketing', false, 'Marketing', ''),
            $categories->create('statistics', false, 'Statistics', ''),
        ]));
        $viewModel = new EmbedPlaceholder($policies, new RequestFake(5), new Escaper());

        self::assertSame(['necessary', 'marketing', 'statistics'], array_map(
            static fn (PolicyCategoryInterface $category): string => $category->getCode(),
            $viewModel->categories()
        ));
        self::assertSame([5], $policies->asked);
    }

    public function testTheTemplateGetsTheEscaperItWasGiven(): void
    {
        $escaper = new Escaper();
        $policies = new StorefrontPolicyFake((new PolicyFactoryFake())->create(ConsentModel::OptIn, 1, 1, [
            (new PolicyCategoryFactoryFake())->create('necessary', true, 'Necessary', ''),
        ]));
        $viewModel = new EmbedPlaceholder($policies, new RequestFake(1), $escaper);

        self::assertInstanceOf(ArgumentInterface::class, $viewModel);
        self::assertSame($escaper, $viewModel->escaper());
    }
}
