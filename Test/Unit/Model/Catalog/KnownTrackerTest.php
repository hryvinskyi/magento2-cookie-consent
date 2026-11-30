<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Unit\Model\Catalog;

use Hryvinskyi\CookieConsent\Api\Data\KnownTrackerInterface;
use Hryvinskyi\CookieConsent\Api\Data\StorageKind;
use Hryvinskyi\CookieConsent\Api\Exception\InvalidPatternException;
use Hryvinskyi\CookieConsent\Model\Catalog\KnownTracker;
use Hryvinskyi\CookieConsent\Model\Consent\CategoryCodeGrammar;
use Hryvinskyi\CookieConsent\Test\Unit\Fake\TrackerPatternFactoryFake;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * @phpstan-type Values array{
 *     pattern?: string,
 *     categoryCode?: string,
 *     provider?: string,
 *     providerUrl?: string,
 *     purpose?: string,
 *     retention?: string,
 *     required?: bool
 * }
 *
 * A catalogue entry keeps what it was given, and refuses at construction every value the tracker rules would refuse
 * on a save, a phrase that is not plain, and a required entry outside the essential category
 */
class KnownTrackerTest extends TestCase
{
    public function testItKeepsWhatItWasGiven(): void
    {
        $entry = $this->entry(
            pattern: '_own_*',
            kind: StorageKind::SessionStorage,
            categoryCode: 'preferences',
            provider: 'Shop',
            providerUrl: 'https://shop.example/privacy',
            purpose: 'Remembers the layout.',
            retention: 'Session'
        );

        self::assertSame('_own_*', $entry->getPattern());
        self::assertSame(StorageKind::SessionStorage, $entry->getStorageKind());
        self::assertSame('preferences', $entry->getCategoryCode());
        self::assertSame('Shop', $entry->getProvider());
        self::assertSame('https://shop.example/privacy', $entry->getProviderUrl());
        self::assertSame('Remembers the layout.', $entry->getPurposePhrase());
        self::assertSame('Session', $entry->getRetentionPhrase());
        self::assertFalse($entry->isRequired());
    }

    public function testARequiredEntryInTheEssentialCategoryIsKept(): void
    {
        $entry = $this->entry(categoryCode: KnownTrackerInterface::ESSENTIAL_CATEGORY_CODE, required: true);

        self::assertTrue($entry->isRequired());
        self::assertSame('necessary', $entry->getCategoryCode());
    }

    public function testAnEntryWithoutAProviderAddressIsKept(): void
    {
        self::assertSame('', $this->entry(providerUrl: '')->getProviderUrl());
    }

    public function testAPatternOutsideTheGrammarIsRefusedWithThePatternsOwnFailureAsTheCause(): void
    {
        try {
            $this->entry(pattern: 'a;b');
        } catch (\InvalidArgumentException $e) {
            self::assertStringContainsString('pattern', $e->getMessage());
            self::assertInstanceOf(InvalidPatternException::class, $e->getPrevious());

            return;
        }

        self::fail('The entry was not refused.');
    }

    /**
     * @return array<string, array{0: Values, 1: string}>
     */
    public static function refusals(): array
    {
        $tooLong = static fn (int $length): string => str_repeat('a', $length);

        return [
            'an empty pattern' => [['pattern' => ''], 'pattern'],
            'four wildcards' => [['pattern' => '*a*b*c*d'], 'pattern'],
            'a category code outside the grammar' => [['categoryCode' => 'Necessary'], 'category code'],
            'an empty category code' => [['categoryCode' => ''], 'category code'],
            'an empty provider' => [['provider' => ''], 'provider'],
            'a provider with surrounding whitespace' => [['provider' => ' Shop'], 'provider'],
            'a provider with a control character' => [['provider' => "Sh\x07op"], 'provider'],
            'a provider over 100 characters' => [['provider' => $tooLong(101)], 'provider'],
            'a provider that is not UTF-8' => [['provider' => "Sh\xC3op"], 'provider'],
            'an http provider address' => [['providerUrl' => 'http://shop.example/privacy'], 'provider address'],
            'a provider address without a host' => [['providerUrl' => 'https://'], 'provider address'],
            'a relative provider address' => [['providerUrl' => '/privacy'], 'provider address'],
            'a provider address over 1024 characters' => [
                ['providerUrl' => 'https://shop.example/' . $tooLong(1004)],
                'provider address',
            ],
            'an empty purpose' => [['purpose' => ''], 'purpose'],
            'a purpose with a trailing space' => [['purpose' => 'Keeps a choice. '], 'purpose'],
            'a purpose with a line feed' => [['purpose' => "Keeps\na choice."], 'purpose'],
            'a purpose over 1000 characters' => [['purpose' => $tooLong(1001)], 'purpose'],
            'an empty retention' => [['retention' => ''], 'retention'],
            'a retention with a tab' => [['retention' => "1\tyear"], 'retention'],
            'a retention over 100 characters' => [['retention' => $tooLong(101)], 'retention'],
            'a required entry outside the essential category' => [
                ['categoryCode' => 'preferences', 'required' => true],
                'required',
            ],
        ];
    }

    /**
     * @param Values $values
     * @param string $named what the message must name
     */
    #[DataProvider('refusals')]
    public function testAValueTheEntryMayNotHoldIsRefused(array $values, string $named): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessageMatches('/' . preg_quote($named, '/') . '/');

        $this->entry(...$values);
    }

    public function testTheLongestValuesTheRulesAllowAreKept(): void
    {
        $entry = $this->entry(
            provider: str_repeat('p', 100),
            providerUrl: 'https://shop.example/' . str_repeat('a', 1003),
            purpose: str_repeat('ü', 1000),
            retention: str_repeat('r', 100)
        );

        self::assertSame(1024, strlen($entry->getProviderUrl()));
        self::assertSame(1000, mb_strlen($entry->getPurposePhrase()));
    }

    public function testTheChecksRunInOrderSoThePatternIsNamedFirst(): void
    {
        $this->expectExceptionMessageMatches('/pattern is outside/');

        $this->entry(pattern: '', categoryCode: 'Bad', provider: '', purpose: '');
    }

    /**
     * Any argument a test leaves out is a valid one
     */
    private function entry(
        string $pattern = 'own',
        StorageKind $kind = StorageKind::Cookie,
        string $categoryCode = 'preferences',
        string $provider = 'Shop',
        string $providerUrl = '',
        string $purpose = 'Keeps a choice.',
        string $retention = '1 year',
        bool $required = false
    ): KnownTracker {
        return new KnownTracker(
            new TrackerPatternFactoryFake(),
            new CategoryCodeGrammar(),
            $pattern,
            $kind,
            $categoryCode,
            $provider,
            $providerUrl,
            $purpose,
            $retention,
            $required
        );
    }
}
