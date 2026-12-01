<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Unit\Model\Admin\Declaration;

use Hryvinskyi\CookieConsent\Api\Data\StorageKind;
use Hryvinskyi\CookieConsent\Api\Data\TrackerChangeKind;
use Hryvinskyi\CookieConsent\Api\Data\TrackerInterface;
use Hryvinskyi\CookieConsent\Model\Admin\Declaration\TrackerRowsPresenter;
use Hryvinskyi\CookieConsent\Model\Tracker\TrackerEditorRow;
use Hryvinskyi\CookieConsent\Model\Tracker\TrackerText;
use Hryvinskyi\CookieConsent\Test\Unit\Model\Declaration\Fake\StoreProviderFake;
use PHPUnit\Framework\TestCase;

/**
 * An editor row reaches the page as plain data: its typed texts or null, what the scope falls back to where its own
 * text is empty, and the moment it was declared as ISO 8601 in UTC
 */
class TrackerRowsPresenterTest extends TestCase
{
    public function testPresentsEveryFieldOfARowOfTheDefaultTexts(): void
    {
        $row = new TrackerEditorRow(
            7,
            '_ga',
            StorageKind::Cookie,
            'statistics',
            'Google',
            'https://policies.google.com/privacy',
            false,
            TrackerInterface::ORIGIN_CATALOG,
            null,
            true,
            TrackerInterface::SOURCE_KNOWN,
            new \DateTimeImmutable('@1793000000'),
            'Tells visitors apart.',
            '2 years',
            true,
            false,
            new TrackerText(0, 'Counts visits.', ''),
            null,
            TrackerChangeKind::Edited
        );

        self::assertSame(
            [[
                'id' => 7,
                'pattern' => '_ga',
                'kind' => 'cookie',
                'category' => 'statistics',
                'provider' => 'Google',
                'providerUrl' => 'https://policies.google.com/privacy',
                'required' => false,
                'source' => 'known',
                'createdAt' => '2026-10-26T07:33:20Z',
                'defaultText' => ['purpose' => 'Counts visits.', 'retention' => ''],
                'storeText' => null,
                'fallback' => ['purpose' => 'Counts visits.', 'retention' => '2 years'],
                'reference' => ['purpose' => 'Counts visits.', 'retention' => '2 years'],
                'ownText' => true,
                'needsText' => false,
                'change' => 'edited',
                'followsLifetime' => false,
            ]],
            $this->presenter()->present([$row], [], 0)
        );
    }

    public function testARowHasTheFieldsOfTheContractFixtureTheIslandReads(): void
    {
        $fixture = json_decode(
            (string) file_get_contents(__DIR__ . '/../../../../_contract/admin-pages/declaration-trackers.json'),
            true,
            512,
            JSON_THROW_ON_ERROR
        );
        self::assertIsArray($fixture);
        $contracts = $fixture['trackers'] ?? null;
        self::assertIsArray($contracts);
        $contract = $contracts[0] ?? null;
        self::assertIsArray($contract);
        $changes = $fixture['changes'] ?? null;
        self::assertIsArray($changes);
        $row = new TrackerEditorRow(
            1,
            '_ga',
            StorageKind::Cookie,
            'statistics',
            '',
            '',
            false,
            TrackerInterface::ORIGIN_CATALOG,
            null,
            true,
            TrackerInterface::SOURCE_KNOWN,
            new \DateTimeImmutable('@0'),
            '',
            '',
            true,
            false
        );

        $presented = $this->presenter()->present([$row], [], 0)[0];

        self::assertSame(array_keys($contract), array_keys($presented));
        self::assertSame(['trackers', 'changes', 'lifetimeDays'], array_keys($fixture));
        self::assertSame(['revision', 'added', 'edited', 'removed', 'since'], array_keys($changes));
    }

    public function testAStoreViewFallsBackToTheDefaultTextElseTheTranslatedPhrase(): void
    {
        $typed = new TrackerEditorRow(
            1,
            '_a',
            StorageKind::Cookie,
            'statistics',
            '',
            '',
            false,
            TrackerInterface::ORIGIN_CATALOG,
            null,
            true,
            TrackerInterface::SOURCE_KNOWN,
            new \DateTimeImmutable('@0'),
            'Phrase A',
            'Phrase R',
            false,
            false,
            new TrackerText(0, 'Typed A', ''),
            new TrackerText(2, '', '1 Jahr')
        );
        $phrased = new TrackerEditorRow(
            2,
            '_b',
            StorageKind::LocalStorage,
            'statistics',
            '',
            '',
            false,
            TrackerInterface::ORIGIN_CATALOG,
            null,
            true,
            TrackerInterface::SOURCE_KNOWN,
            new \DateTimeImmutable('@0'),
            'Phrase B',
            '',
            true,
            false
        );

        $rows = $this->presenter()->present(
            [$typed, $phrased],
            ['Phrase A' => 'Satz A', 'Phrase R' => 'Satz R', 'Phrase B' => 'Satz B'],
            2
        );

        self::assertSame(['purpose' => 'Typed A', 'retention' => 'Satz R'], $rows[0]['fallback']);
        self::assertSame(['purpose' => '', 'retention' => '1 Jahr'], $rows[0]['storeText']);
        self::assertSame(['purpose' => 'Satz B', 'retention' => ''], $rows[1]['fallback']);
        self::assertNull($rows[1]['defaultText']);
        self::assertSame(
            ['purpose' => 'Typed A', 'retention' => 'Phrase R'],
            $rows[0]['reference'],
            'The default texts show the typed text, else the source phrase itself, never the store view\'s wording.'
        );
        self::assertSame(
            ['purpose' => 'Phrase B', 'retention' => ''],
            $rows[1]['reference'],
            'A tracker worded by its source phrase alone has that phrase to translate from.'
        );
        self::assertNull($rows[1]['change']);
    }

    public function testATrackerTheStoreSetsHasTheNameTheStoreGoesByInTheScope(): void
    {
        $row = new TrackerEditorRow(
            3,
            'form_key',
            StorageKind::Cookie,
            'necessary',
            TrackerInterface::PROVIDER_STORE,
            '',
            true,
            TrackerInterface::ORIGIN_CATALOG,
            null,
            true,
            TrackerInterface::SOURCE_KNOWN,
            new \DateTimeImmutable('@0'),
            'Protects forms.',
            '1 day',
            true,
            false
        );

        self::assertSame('Northwind', $this->presenter()->present([$row], [], 2)[0]['provider']);
        self::assertSame('Main Website Store', $this->presenter()->present([$row], [], 0)[0]['provider']);
    }

    private function presenter(): TrackerRowsPresenter
    {
        return new TrackerRowsPresenter(new StoreProviderFake([0 => 'Main Website Store', 2 => 'Northwind']));
    }
}
