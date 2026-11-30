<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Unit\Model\Wizard\Section;

use Hryvinskyi\CookieConsent\Model\Admin\Page\AdminPageExistsInterface;
use Hryvinskyi\CookieConsent\Model\Admin\Page\KeyedAdminUrlInterface;
use Hryvinskyi\CookieConsent\Model\Wizard\Section\LinksSection;
use Hryvinskyi\CookieConsent\Test\Unit\Model\Wizard\ConsentWizardScenario;
use Magento\Framework\AuthorizationInterface;
use PHPUnit\Framework\TestCase;

/**
 * The links section: the Declaration, Observed and Overview pages as addresses of the session, each written with the
 * route id; a page that is not there, or that the admin may not open, is null
 */
class LinksSectionTest extends TestCase
{
    use ConsentWizardScenario;

    public function testTheSectionIsTheContractsOverItsAdmin(): void
    {
        $section = $this->section([], [], static fn (string $route): string => 'https://admin.test/admin/'
            . str_replace('hryvinskyi_cookieconsent/', 'cookieconsent/', $route) . '/key/0a1b2c/');

        $this->assertContract($section->getData(), 'extensionData', 'cookie_consent', 'links');
    }

    public function testEveryPageThereAndAllowedIsAnAddress(): void
    {
        self::assertSame('links', $this->section([], [])->getKey());
        self::assertSame(
            [
                'declaration' => 'https://admin.test/hryvinskyi_cookieconsent/declaration/index/',
                'observed' => 'https://admin.test/hryvinskyi_cookieconsent/observed/index/',
                'overview' => 'https://admin.test/hryvinskyi_cookieconsent/overview/index/',
            ],
            $this->section([], [])->getData()
        );
    }

    public function testAMissingPageAndADeniedOneAreNull(): void
    {
        $data = $this->section(['hryvinskyi_cookieconsent/observed/index'], ['Hryvinskyi_CookieConsent::overview'])
            ->getData();

        self::assertSame(
            ['declaration' => 'https://admin.test/hryvinskyi_cookieconsent/declaration/index/', 'observed' => null,
                'overview' => null],
            $data
        );
    }

    /**
     * The section over the pages that are missing and the access rules the admin lacks
     *
     * @param list<string> $missing routes without an action
     * @param list<string> $denied access rules the admin lacks
     * @param (callable(string): string)|null $address the address of a route; the route under the admin's host when
     *     left out
     * @return LinksSection
     */
    private function section(array $missing, array $denied, ?callable $address = null): LinksSection
    {
        $urls = $this->createMock(KeyedAdminUrlInterface::class);
        $urls->method('getUrl')->willReturnCallback(
            $address ?? static fn (string $route): string => 'https://admin.test/' . $route . '/'
        );
        $authorization = $this->createMock(AuthorizationInterface::class);
        $authorization->method('isAllowed')->willReturnCallback(
            static fn (string $resource): bool => !in_array($resource, $denied, true)
        );
        $pages = $this->createMock(AdminPageExistsInterface::class);
        $pages->method('exists')->willReturnCallback(
            static fn (string $route): bool => !in_array($route, $missing, true)
        );

        return new LinksSection($urls, $authorization, $pages);
    }
}
