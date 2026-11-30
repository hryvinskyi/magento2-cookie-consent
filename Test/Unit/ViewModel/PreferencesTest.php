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
use Hryvinskyi\CookieConsent\Api\Data\StorageKind;
use Hryvinskyi\CookieConsent\Test\Unit\Fake\BannerTextsFactoryFake;
use Hryvinskyi\CookieConsent\Test\Unit\Fake\BannerTextsFake;
use Hryvinskyi\CookieConsent\Test\Unit\Fake\PolicyCategoryFactoryFake;
use Hryvinskyi\CookieConsent\Test\Unit\Fake\PolicyFactoryFake;
use Hryvinskyi\CookieConsent\Test\Unit\Fake\RequestFake;
use Hryvinskyi\CookieConsent\Test\Unit\Fake\StorefrontPolicyFake;
use Hryvinskyi\CookieConsent\Test\Unit\Model\Declaration\Fake\DeclarationCategoryFactoryFake;
use Hryvinskyi\CookieConsent\Test\Unit\Model\Declaration\Fake\DeclarationDataFactoryFake;
use Hryvinskyi\CookieConsent\Test\Unit\Model\Declaration\Fake\DeclarationReaderFake;
use Hryvinskyi\CookieConsent\Test\Unit\Model\Declaration\Fake\DeclarationTrackerFactoryFake;
use Hryvinskyi\CookieConsent\Test\Unit\ViewModel\Fake\RuntimeAddressesFake;
use Hryvinskyi\CookieConsent\ViewModel\Preferences;
use Magento\Framework\Escaper;
use PHPUnit\Framework\TestCase;

/**
 * The view model hands over the current store's categories in its order, how many trackers each declares, the
 * banner's wording and the declaration's address, each read for the current store
 */
class PreferencesTest extends TestCase
{
    public function testTheCategoriesAreTheCurrentStoresPolicyInItsOrder(): void
    {
        $parts = $this->parts(7);

        $codes = array_map(
            static fn (PolicyCategoryInterface $category): string => $category->getCode(),
            $parts['viewModel']->categories()
        );

        self::assertSame(['necessary', 'statistics', 'marketing'], $codes);
        self::assertSame([7], $parts['policies']->asked);
    }

    public function testEachCategoryCountsItsDeclaredTrackersAndAnUndeclaredOneHasNone(): void
    {
        $parts = $this->parts(3);

        self::assertSame(['necessary' => 2, 'statistics' => 1], $parts['viewModel']->trackerCounts());
        self::assertSame([3], $parts['declaration']->asked);
    }

    public function testOneTrackerIsOneCookieAndAnyOtherNumberIsCookies(): void
    {
        $viewModel = $this->parts(1)['viewModel'];

        self::assertSame('1 cookie', $viewModel->countLabel(1));
        self::assertSame('0 cookies', $viewModel->countLabel(0));
        self::assertSame('2 cookies', $viewModel->countLabel(2));
        self::assertSame('21 cookies', $viewModel->countLabel(21));
    }

    public function testTheTextsAndTheDeclarationAddressAreTheCurrentStores(): void
    {
        $parts = $this->parts(5);

        self::assertSame('Allow every cookie', $parts['viewModel']->texts()->getAcceptLabel());
        self::assertSame('Only what is needed', $parts['viewModel']->texts()->getRejectLabel());
        self::assertSame(
            'https://shop.example/store-5/cookie-consent/ui/declaration',
            $parts['viewModel']->declarationAddress()
        );
        self::assertSame([5, 5], $parts['texts']->stores);
        self::assertSame([5], $parts['addresses']->asked);
    }

    public function testTheTemplateGetsTheEscaperItWasGiven(): void
    {
        $parts = $this->parts(1);

        self::assertSame($parts['escaper'], $parts['viewModel']->escaper());
    }

    /**
     * A view model reading fixed fakes for the store given
     *
     * @param int $storeId
     * @return array{viewModel: Preferences, policies: StorefrontPolicyFake, declaration: DeclarationReaderFake,
     *     texts: BannerTextsFake, addresses: RuntimeAddressesFake, escaper: Escaper}
     */
    private function parts(int $storeId): array
    {
        $categories = new PolicyCategoryFactoryFake();
        $policies = new StorefrontPolicyFake((new PolicyFactoryFake())->create(ConsentModel::OptIn, 4, 31536000, [
            $categories->create('necessary', true, 'Necessary', 'Needed for the shop.'),
            $categories->create('statistics', false, 'Statistics', 'How the shop is used.'),
            $categories->create('marketing', false, 'Marketing', 'Offers elsewhere.'),
        ]));
        $trackers = new DeclarationTrackerFactoryFake();
        $declared = new DeclarationCategoryFactoryFake();
        $declaration = new DeclarationReaderFake((new DeclarationDataFactoryFake())->create([
            $declared->create('necessary', true, 'Necessary', '', [
                $trackers->create('form_key', StorageKind::Cookie, 'This shop', '', '', ''),
                $trackers->create('PHPSESSID', StorageKind::Cookie, 'This shop', '', '', ''),
            ]),
            $declared->create('statistics', false, 'Statistics', '', [
                $trackers->create('_ga', StorageKind::Cookie, 'Google', '', '', ''),
            ]),
        ]));
        $texts = new BannerTextsFake((new BannerTextsFactoryFake())->create(
            'We use cookies',
            'A message.',
            'Allow every cookie',
            'Only what is needed',
            'Let me choose',
            'Privacy policy',
            '',
            'Renewed',
            'Renewed message.',
            'Signal applied.',
            'Saved.'
        ));
        $addresses = new RuntimeAddressesFake();
        $escaper = new Escaper();

        return [
            'viewModel' => new Preferences(
                $policies,
                $declaration,
                $texts,
                $addresses,
                new RequestFake($storeId),
                $escaper
            ),
            'policies' => $policies,
            'declaration' => $declaration,
            'texts' => $texts,
            'addresses' => $addresses,
            'escaper' => $escaper,
        ];
    }
}
