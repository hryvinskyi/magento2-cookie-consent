<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Unit\Model\Attention;

use Hryvinskyi\CookieConsent\Api\Data\AttentionItemInterface;
use Hryvinskyi\CookieConsent\Api\Data\AttentionSeverity;
use Hryvinskyi\CookieConsent\Api\Data\ObservationState;
use Hryvinskyi\CookieConsent\Api\Data\ShareBasis;
use Hryvinskyi\CookieConsent\Model\Attention\Provider\UnconsentedTrackersItem;
use Hryvinskyi\CookieConsent\Model\Observation\Sighting\FlaggedHost;
use Hryvinskyi\CookieConsent\Test\Unit\Model\Attention\Fake\AttentionItemFactoryFake;
use Hryvinskyi\CookieConsent\Test\Unit\Model\Rule\Hit\Fake\ObservationFlagsFake;
use PHPUnit\Framework\TestCase;

/**
 * The names set without consent over the last seven days and not in the declaration are an error that opens the
 * Observed page on them; while there are none, nothing asks for attention
 */
class UnconsentedTrackersItemTest extends TestCase
{
    public function testNoNameSetWithoutConsentNoItem(): void
    {
        self::assertSame([], $this->provider(new ObservationFlagsFake())->items(null));
    }

    public function testTheNamesOfEveryHostAreCountedAndOpenTheObservedPageOnThem(): void
    {
        $flags = new ObservationFlagsFake([
            $this->host('static.analytics.example', ['_exa_uid_3912', '_exa_session']),
            $this->host('tags.ads.example', ['_exb_click']),
        ]);

        $item = $this->only($this->provider($flags)->items(1));

        self::assertSame([UnconsentedTrackersItem::DAYS], $flags->asked);
        self::assertSame('unconsented_trackers', $item->getCode());
        self::assertSame(AttentionSeverity::Error, $item->getSeverity());
        self::assertSame('3 trackers are set without consent', $item->getTitle());
        self::assertSame('Seen in the last 7 days and not in the declaration.', $item->getDetail());
        self::assertSame('Open Observed', $item->getActionLabel());
        self::assertSame('hryvinskyi_cookieconsent/observed/index', $item->getActionRoute());
        self::assertSame(['flagged' => '1'], $item->getActionParams());
    }

    public function testOneNameIsInTheSingular(): void
    {
        $flags = new ObservationFlagsFake([$this->host('static.analytics.example', ['_exa_uid_3912'])]);

        self::assertSame(
            '1 tracker is set without consent',
            $this->only($this->provider($flags)->items(null))->getTitle()
        );
    }

    private function provider(ObservationFlagsFake $flags): UnconsentedTrackersItem
    {
        return new UnconsentedTrackersItem($flags, new AttentionItemFactoryFake());
    }

    /**
     * @param list<string> $names
     */
    private function host(string $host, array $names): FlaggedHost
    {
        return new FlaggedHost($host, $names, ObservationState::Before, 12, 0.2, ShareBasis::Visits);
    }

    /**
     * @param list<AttentionItemInterface> $items
     */
    private function only(array $items): AttentionItemInterface
    {
        self::assertCount(1, $items);

        return $items[0];
    }
}
