<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Unit\Model\Document;

use Hryvinskyi\CookieConsent\Api\Data\ConsentRecordInterface;
use Hryvinskyi\CookieConsent\Api\Data\DecisionMethod;
use Hryvinskyi\CookieConsent\Api\Data\DecisionSource;
use Hryvinskyi\CookieConsent\Model\Document\DecisionWording;
use Hryvinskyi\CookieConsent\Test\Unit\Model\Document\Fake\LabelsFake;
use Hryvinskyi\CookieConsent\Test\Unit\Model\Record\Fake\ConsentRecordFactoryFake;
use Hryvinskyi\CookieConsent\Test\Unit\Model\Record\Fake\Ids;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * Where a decision was made, worded with its page for each source, and the privacy signal worded from its method
 */
class DecisionWordingTest extends TestCase
{
    /**
     * @return array<string, array{DecisionSource, string}>
     */
    public static function places(): array
    {
        return [
            'banner' => [DecisionSource::Banner, 'In the banner on /bags.html'],
            'settings' => [DecisionSource::Preferences, 'In the cookie settings on /bags.html'],
            'declaration' => [DecisionSource::Declaration, 'On the declaration page, /bags.html'],
            'embed' => [DecisionSource::Embed, 'In an embed placeholder on /bags.html'],
            'signal' => [DecisionSource::Signal, 'Applied from the browser’s signal on /bags.html'],
            'script' => [DecisionSource::Api, 'By the page script on /bags.html'],
            'unknown' => [DecisionSource::Unknown, 'On /bags.html'],
        ];
    }

    #[DataProvider('places')]
    public function testEachSourceNamesWhereOnThePage(DecisionSource $source, string $where): void
    {
        $record = $this->record(DecisionMethod::AcceptAll, $source, '/bags.html');

        self::assertSame($where, (new DecisionWording())->where($record, new LabelsFake()));
    }

    public function testAPrivacySignalIsWordedFromItsMethodWhateverSourceTheBrowserNamed(): void
    {
        $record = $this->record(DecisionMethod::PrivacySignal, DecisionSource::Banner, '/');
        $wording = new DecisionWording();

        self::assertSame('Applied from the browser’s signal on /', $wording->where($record, new LabelsFake()));
        self::assertSame(
            'Browser signal (Global Privacy Control), no banner shown',
            $wording->madeIn($record, new LabelsFake())
        );
    }

    public function testAnUnknownPageIsSaidToBeUnknown(): void
    {
        $record = $this->record(DecisionMethod::RejectAll, DecisionSource::Banner, '');
        $wording = new DecisionWording();

        self::assertSame('In the banner on an unknown page', $wording->where($record, new LabelsFake()));
        self::assertSame('Not known', $wording->page($record, new LabelsFake()));
    }

    public function testAPageIsPutInAsStoredNotTranslated(): void
    {
        $labels = new LabelsFake(['/%1' => 'translated']);
        $record = $this->record(DecisionMethod::RejectAll, DecisionSource::Unknown, '/%1');

        self::assertSame('On /%1', (new DecisionWording())->where($record, $labels));
    }

    private function record(DecisionMethod $method, DecisionSource $source, string $page): ConsentRecordInterface
    {
        return (new ConsentRecordFactoryFake())->create(
            Ids::of(1),
            1,
            str_repeat('a', 64),
            4,
            $method,
            ['necessary'],
            1794602515,
            1794602517,
            '',
            null,
            null,
            false,
            $page,
            $source
        );
    }
}
