<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Unit\Model\Admin\TextHelp;

use Hryvinskyi\CookieConsent\Api\Data\TextHelpAvailability;
use Hryvinskyi\CookieConsent\Model\Admin\Page\KeyedAdminUrlInterface;
use Hryvinskyi\CookieConsent\Model\Admin\TextHelp\TextHelpLinks;
use Hryvinskyi\CookieConsent\Model\TextHelp\Availability;
use Hryvinskyi\CookieConsent\Model\TextHelp\Presentation;
use PHPUnit\Framework\TestCase;

/**
 * Every text-help address is a keyed admin address of its route and parameters, and a link without a route is no link
 */
class TextHelpLinksTest extends TestCase
{
    /**
     * @var list<string>
     */
    private array $built = [];

    /**
     * @var TextHelpLinks
     */
    private TextHelpLinks $links;

    protected function setUp(): void
    {
        $this->built = [];
        $url = $this->createMock(KeyedAdminUrlInterface::class);
        $url->method('getUrl')->willReturnCallback(function (string $route, array $params = []): string {
            $query = http_build_query($params);
            $this->built[] = $route . ($query === '' ? '' : '?' . $query);

            return 'https://admin.test/admin/' . $route . '/key/1a2b/';
        });
        $this->links = new TextHelpLinks($url);
    }

    public function testAPausedActionsLinkCarriesItsLabelAndTheKeyedAddressOfItsRouteAndParameters(): void
    {
        $link = $this->links->paused(new Availability(
            TextHelpAvailability::Paused,
            'The key was refused.',
            'Open usage',
            'texthelp/usage/index',
            ['tab' => 'keys']
        ));

        self::assertSame(
            ['label' => 'Open usage', 'url' => 'https://admin.test/admin/texthelp/usage/index/key/1a2b/'],
            $link
        );
        self::assertSame(['texthelp/usage/index?tab=keys'], $this->built);
    }

    public function testAnActionWithoutALinkHasNoneAndBuildsNoAddress(): void
    {
        self::assertNull($this->links->paused(new Availability(TextHelpAvailability::Paused, 'Limit reached')));
        self::assertNull($this->links->paused(new Availability(TextHelpAvailability::Available)));
        self::assertSame([], $this->built);
    }

    public function testTheSetUpLinkIsAKeyedAddressAndAbsentWithoutARoute(): void
    {
        $link = $this->links->setUp($this->presentation('texthelp/setup'));

        self::assertSame(['label' => 'Set it up', 'url' => 'https://admin.test/admin/texthelp/setup/key/1a2b/'], $link);
        self::assertNull($this->links->setUp($this->presentation('')));
        self::assertSame(['texthelp/setup'], $this->built);
    }

    public function testTheAddressAnActionIsAskedAtIsTheKeyedAddressOfItsRoute(): void
    {
        self::assertSame(
            'https://admin.test/admin/hryvinskyi_cookieconsent/texthelp/translate/key/1a2b/',
            $this->links->address('hryvinskyi_cookieconsent/texthelp/translate')
        );
        self::assertSame(['hryvinskyi_cookieconsent/texthelp/translate'], $this->built);
    }

    private function presentation(string $setUpRoute): Presentation
    {
        return new Presentation(
            'Suggest',
            'Suggest another',
            'Translate',
            'Writing…',
            'Writing %1 of %2…',
            'Suggested text',
            'Read it before you save.',
            'Discard',
            'Not set up.',
            'Set it up',
            $setUpRoute
        );
    }
}
