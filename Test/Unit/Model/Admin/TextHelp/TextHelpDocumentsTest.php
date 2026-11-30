<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Unit\Model\Admin\TextHelp;

use Hryvinskyi\CookieConsent\Api\Data\TextHelpAvailability;
use Hryvinskyi\CookieConsent\Model\Admin\Declaration\DeclarationTextHelp;
use Hryvinskyi\CookieConsent\Model\Admin\Observed\ObservedTextHelp;
use Hryvinskyi\CookieConsent\Model\Admin\Page\KeyedAdminUrlInterface;
use Hryvinskyi\CookieConsent\Model\Admin\TextHelp\TextHelpLinks;
use Hryvinskyi\CookieConsent\Model\TextHelp\Availability;
use Hryvinskyi\CookieConsent\Model\TextHelp\Presentation;
use Hryvinskyi\CookieConsent\Test\Unit\Model\Wizard\Fake\TextHelpFake;
use PHPUnit\Framework\TestCase;

/**
 * The text help the Declaration and Observed pages print: nothing but "not present" without an implementation, and
 * otherwise the words a drawer shows, the set-up link, and each action's state with the link a paused one offers
 */
class TextHelpDocumentsTest extends TestCase
{
    private const LINK = ['label' => 'Open usage', 'url' => 'https://admin.test/admin/texthelp/usage/index/key/1a2b/'];

    public function testWithoutAnImplementationBothPagesPrintOnlyThatTextHelpIsAbsent(): void
    {
        $absent = new TextHelpFake();

        self::assertSame(['present' => false], (new ObservedTextHelp($absent, $this->links()))->data());
        self::assertSame(['present' => false], (new DeclarationTextHelp($absent, $this->links()))->data());
    }

    public function testTheObservedDrawerCarriesThePausedSuggestionsLinkAndNoLabelOfARunOfTexts(): void
    {
        $data = (new ObservedTextHelp($this->pausedWithLink(), $this->links()))->data();

        self::assertTrue($data['present']);
        self::assertSame(
            ['suggest' => ['state' => 'paused', 'reason' => 'The key was refused.', 'link' => self::LINK]],
            $data['availability']
        );
        self::assertArrayNotHasKey('progressLabel', $data['presentation']);
        self::assertSame('Discard', $data['presentation']['discardLabel']);
    }

    public function testTheDeclarationCarriesEachPausedActionsLinkAndNoLabelOfARunOfTexts(): void
    {
        $data = (new DeclarationTextHelp($this->pausedWithLink(), $this->links()))->data();

        self::assertTrue($data['present']);
        $paused = ['state' => 'paused', 'reason' => 'The key was refused.', 'link' => self::LINK];
        self::assertSame(['suggest' => $paused, 'translate' => $paused], $data['availability']);
        self::assertArrayNotHasKey('progressLabel', $data['presentation']);
        self::assertSame(
            'https://admin.test/admin/hryvinskyi_cookieconsent/texthelp/translate/key/1a2b/',
            $data['translate']
        );
    }

    public function testAnActionThatCanBeAskedOffersNoLink(): void
    {
        $help = new TextHelpFake($this->presentation(), new Availability(TextHelpAvailability::Available));

        $data = (new ObservedTextHelp($help, $this->links()))->data();

        self::assertTrue($data['present']);
        self::assertSame(
            ['suggest' => ['state' => 'available', 'reason' => '', 'link' => null]],
            $data['availability']
        );
    }

    private function pausedWithLink(): TextHelpFake
    {
        return new TextHelpFake($this->presentation(), new Availability(
            TextHelpAvailability::Paused,
            'The key was refused.',
            'Open usage',
            'texthelp/usage/index'
        ));
    }

    private function presentation(): Presentation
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
            'Set it up'
        );
    }

    private function links(): TextHelpLinks
    {
        $url = $this->createMock(KeyedAdminUrlInterface::class);
        $url->method('getUrl')->willReturnCallback(
            static fn (?string $route = null): string => 'https://admin.test/admin/' . $route . '/key/1a2b/'
        );

        return new TextHelpLinks($url);
    }
}
