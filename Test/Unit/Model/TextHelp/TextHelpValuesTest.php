<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Unit\Model\TextHelp;

use Hryvinskyi\CookieConsent\Api\Data\StorageKind;
use Hryvinskyi\CookieConsent\Api\Data\TextHelpAvailability;
use Hryvinskyi\CookieConsent\Api\Data\TextHelpOutcome;
use Hryvinskyi\CookieConsent\Api\Data\TextHelpTextKind;
use Hryvinskyi\CookieConsent\Model\Category\CategoryRules;
use Hryvinskyi\CookieConsent\Model\TextHelp\Availability;
use Hryvinskyi\CookieConsent\Model\TextHelp\Draft;
use Hryvinskyi\CookieConsent\Model\TextHelp\Presentation;
use Hryvinskyi\CookieConsent\Model\TextHelp\Result;
use Hryvinskyi\CookieConsent\Model\Tracker\TrackerRules;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * The text kinds carry the limits the core's rules apply, and no text-help value can be built in a shape the
 * admin could not use
 */
class TextHelpValuesTest extends TestCase
{
    public function testTheKindsCarryTheLimitsOfTheRulesThatSaveTheirTexts(): void
    {
        self::assertSame(TrackerRules::MAX_PURPOSE_LENGTH, TextHelpTextKind::Purpose->maxLength());
        self::assertSame(TrackerRules::MAX_RETENTION_LENGTH, TextHelpTextKind::Retention->maxLength());
        self::assertSame(CategoryRules::MAX_NAME_LENGTH, TextHelpTextKind::CategoryName->maxLength());
        self::assertSame(CategoryRules::MAX_DESCRIPTION_LENGTH, TextHelpTextKind::CategoryDescription->maxLength());
        self::assertSame(
            ['banner_title' => 120, 'banner_message' => 1000, 'button_label' => 60, 'link_text' => 60],
            [
                'banner_title' => TextHelpTextKind::BannerTitle->maxLength(),
                'banner_message' => TextHelpTextKind::BannerMessage->maxLength(),
                'button_label' => TextHelpTextKind::ButtonLabel->maxLength(),
                'link_text' => TextHelpTextKind::LinkText->maxLength(),
            ]
        );
    }

    public function testOnlyAPurposeABannerMessageAndACategoryDescriptionMayHoldALineBreak(): void
    {
        $multiline = array_values(array_map(
            static fn (TextHelpTextKind $kind): string => $kind->value,
            array_filter(
                TextHelpTextKind::cases(),
                static fn (TextHelpTextKind $kind): bool => $kind->allowsLineBreaks()
            )
        ));

        self::assertSame(['purpose', 'banner_message', 'category_description'], $multiline);
    }

    public function testOnlyTheirOwnCaseIsAnsweredOrAvailable(): void
    {
        foreach (TextHelpOutcome::cases() as $outcome) {
            self::assertSame($outcome === TextHelpOutcome::Answered, $outcome->isAnswered(), $outcome->value);
        }
        foreach (TextHelpAvailability::cases() as $status) {
            self::assertSame($status === TextHelpAvailability::Available, $status->isAvailable(), $status->value);
        }
    }

    public function testADraftNeedsAName(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        new Draft('  ', StorageKind::Cookie);
    }

    public function testAPresentationKeepsAnAdminRouteAndItsParameters(): void
    {
        $presentation = $this->presentation('helper/setup/index', ['id' => 'text_help']);

        self::assertSame('helper/setup/index', $presentation->getSetUpRoute());
        self::assertSame(['id' => 'text_help'], $presentation->getSetUpRouteParams());
        self::assertSame([], $this->presentation('', [])->getSetUpRouteParams());
    }

    /**
     * @return array<string, array{string, array<mixed>}>
     */
    public static function badLinks(): array
    {
        return [
            'an absolute address' => ['https://evil.test/admin', []],
            'a host-relative address' => ['//evil.test/admin', []],
            'four segments' => ['a/b/c/d', []],
            'a query' => ['helper/setup?x=1', []],
            'parameters without a route' => ['', ['id' => 'x']],
            'a parameter without a name' => ['helper/setup', ['x']],
            'a parameter named by more than a word' => ['helper/setup', ['a b' => 'x']],
            'a parameter that is not a string' => ['helper/setup', ['id' => 1]],
        ];
    }

    /**
     * @param array<mixed> $params
     */
    #[DataProvider('badLinks')]
    public function testAPresentationRefusesALinkOutsideTheAdmin(string $route, array $params): void
    {
        $this->expectException(\InvalidArgumentException::class);

        $this->presentation($route, $params);
    }

    public function testOnlyAPausedAvailabilityCarriesAReason(): void
    {
        $paused = new Availability(TextHelpAvailability::Paused, 'Limit reached');
        self::assertSame('Limit reached', $paused->getReason());
        $this->expectException(\InvalidArgumentException::class);

        new Availability(TextHelpAvailability::NotConfigured, 'Not set up');
    }

    public function testAPausedAvailabilityOffersALinkWithItsLabelAndAdminRoute(): void
    {
        $paused = new Availability(TextHelpAvailability::Paused, 'Switched off', 'Change', 'texthelp/settings/edit', [
            'section' => 'texthelp',
        ]);

        self::assertSame('Change', $paused->getLinkLabel());
        self::assertSame('texthelp/settings/edit', $paused->getLinkRoute());
        self::assertSame(['section' => 'texthelp'], $paused->getLinkRouteParams());
        $plain = new Availability(TextHelpAvailability::Paused);
        self::assertSame(['', '', []], [$plain->getLinkLabel(), $plain->getLinkRoute(), $plain->getLinkRouteParams()]);
    }

    /**
     * @return array<string, array{TextHelpAvailability, string, string, array<string, string>}>
     */
    public static function badPausedLinks(): array
    {
        $route = 'texthelp/settings/edit';

        return [
            'a link on an available action' => [TextHelpAvailability::Available, 'Change', $route, []],
            'a link on an action not set up' => [TextHelpAvailability::NotConfigured, 'Change', $route, []],
            'a link without a label' => [TextHelpAvailability::Paused, ' ', $route, []],
            'a label without a route' => [TextHelpAvailability::Paused, 'Change', '', []],
            'a route that is an address' => [TextHelpAvailability::Paused, 'Change', 'https://example.com/a/b', []],
            'a route of four parts' => [TextHelpAvailability::Paused, 'Change', 'texthelp/a/b/c', []],
            'parameters without a link' => [TextHelpAvailability::Paused, '', '', ['tab' => 'keys']],
            'a parameter named by more than a word' => [
                TextHelpAvailability::Paused,
                'Change',
                'texthelp/usage/index',
                ['a b' => 'keys'],
            ],
        ];
    }

    /**
     * @param array<string, string> $params
     */
    #[DataProvider('badPausedLinks')]
    public function testALinkIsOnlyAPausedActionsAndNeedsALabelAndAnAdminRoutePath(
        TextHelpAvailability $status,
        string $label,
        string $route,
        array $params
    ): void {
        $this->expectException(\InvalidArgumentException::class);

        new Availability($status, '', $label, $route, $params);
    }

    public function testAnAnsweredResultCarriesNoReason(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        new Result(TextHelpOutcome::Answered, 'Text', reason: 'Why');
    }

    public function testAnUnansweredResultCarriesNoText(): void
    {
        self::assertSame('Too often', (new Result(TextHelpOutcome::SlowDown, reason: 'Too often'))->getReason());
        $this->expectException(\InvalidArgumentException::class);

        new Result(TextHelpOutcome::Refused, retention: '1 year');
    }

    /**
     * @param array<mixed> $params
     */
    private function presentation(string $route, array $params): Presentation
    {
        return new Presentation('S', 'A', 'T', 'B', '%1 of %2', 'By', 'Note', '', 'Off', 'Set up', $route, $params);
    }
}
