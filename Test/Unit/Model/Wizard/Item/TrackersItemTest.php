<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Unit\Model\Wizard\Item;

use Hryvinskyi\AdminSetupWizard\Api\Exception\InvalidWizardRequestException;
use Hryvinskyi\CookieConsent\Api\Data\ObservationStatus;
use Hryvinskyi\CookieConsent\Model\Wizard\Item\KnownTrackerKeys;
use Hryvinskyi\CookieConsent\Model\Wizard\Item\TrackersItem;
use Hryvinskyi\CookieConsent\Model\Wizard\Item\TrackersSave;
use Hryvinskyi\CookieConsent\Model\Wizard\Item\TrackersSlice;
use Hryvinskyi\CookieConsent\Test\Unit\Model\Declaration\Fake\StoreProviderFake;
use Hryvinskyi\CookieConsent\Test\Unit\Model\Wizard\ConsentWizardScenario;
use Hryvinskyi\CookieConsent\Test\Unit\Model\Wizard\Fake\CurrentLocaleTranslatorFake;
use Hryvinskyi\CookieConsent\Test\Unit\Model\Wizard\Fake\ListQueryFactoryFake;
use Hryvinskyi\CookieConsent\Test\Unit\Model\Wizard\TrackersBlockingScenario;
use PHPUnit\Framework\TestCase;

/**
 * The trackers item gives the fixture's slice — declared, known and waiting trackers, worded for the admin user —
 * and its save stores in order a category change, the chosen known entries in one call and each classified name
 * through the inbox, answering one outcome per row; the same body again stores nothing more
 */
class TrackersItemTest extends TestCase
{
    use ConsentWizardScenario;
    use TrackersBlockingScenario;

    public function testTheItemGivesTheContractSlice(): void
    {
        $item = new TrackersItem($this->trackersSlice());

        self::assertSame('trackers', $item->getId());
        self::assertSame('Hryvinskyi_CookieConsent::setup', $item->getAclResource());
        $this->assertContract($item->getEndpoints(), 'items', 'trackers', 'endpoints');
        $this->assertContract($item->state(), 'items', 'trackers', 'state');
    }

    public function testTheWaitingNamesAreTheNewestPageOfTheInbox(): void
    {
        $this->trackersSlice()->state();

        $query = $this->inbox()->queries[0] ?? null;
        self::assertNotNull($query);
        self::assertSame(
            [ObservationStatus::Waiting, '', 0, TrackersSlice::WAITING_CAP],
            [$query->getTab(), $query->getSearch(), $query->getOffset(), $query->getLimit()]
        );
    }

    public function testTheConsentCookieSaysItsRetentionFollowsTheLifetimeSetting(): void
    {
        $this->trackerStore()->followingLifetime = ['form_key'];

        $declared = $this->trackersSlice()->state()['declared'];

        self::assertSame(
            ['form_key' => true, '_track_id' => false, 'loyalty_tier' => false],
            array_combine(array_column($declared, 'name'), array_column($declared, 'followsLifetime'))
        );
    }

    public function testEveryPhraseIsWordedForTheAdminUserInOnePass(): void
    {
        $translator = new CurrentLocaleTranslatorFake([
            'Protects forms against forged requests.' => 'Schützt Formulare vor gefälschten Anfragen.',
            'Until cleared' => 'Bis zum Löschen',
        ]);
        $slice = new TrackersSlice(
            $this->trackerStore(),
            $this->knownTrackers(),
            new KnownTrackerKeys(),
            $this->inbox(),
            new ListQueryFactoryFake(),
            $translator,
            new StoreProviderFake()
        );

        $state = $slice->state();

        self::assertCount(1, $translator->calls);
        self::assertSame('Schützt Formulare vor gefälschten Anfragen.', $state['declared'][0]['purpose']);
        self::assertSame(
            'Tells visitors apart to count visits.',
            $state['declared'][1]['purpose'],
            'a typed default text is shown as typed'
        );
        self::assertSame('Bis zum Löschen', $state['waiting'][1]['suggestion']['keptFor'] ?? null);
    }

    public function testTheSaveAnswersOneOutcomePerRowAndTheNewSlice(): void
    {
        $body = $this->contractBody('items', 'trackers', 'save', 'body');

        $this->assertContract($this->trackersSave()->save($body, 'admin'), 'items', 'trackers', 'save', 'answer');

        self::assertCount(1, $this->knownTrackers()->declareCalls, 'the known entries are declared in one call');
        $declared = $this->inbox()->declared;
        self::assertSame([32, 31, 40], array_column($declared, 0));
        self::assertSame(['admin', 'admin', 'admin'], array_column($declared, 2));
        $draft = $declared[0][1];
        self::assertSame(
            ['statistics', 'ab_*', 'Sample Tests', false],
            [$draft->getCategoryCode(), $draft->getPattern(), $draft->getProvider(), $draft->holdsBackHost()],
            'the catalogue\'s suggested pattern is declared, and the host is never held back here'
        );
        self::assertSame('', $declared[1][1]->getPattern(), 'without a suggestion the observed name is declared');
    }

    public function testTheSameBodyAgainStoresNothingMore(): void
    {
        $body = $this->contractBody('items', 'trackers', 'save', 'body');
        $this->trackersSave()->save($body, 'admin');
        $saves = $this->trackerStore()->saves;
        $trackers = count($this->trackerStore()->forStore(0));

        $this->assertContract($this->trackersSave()->save($body, 'admin'), 'items', 'trackers', 'repeat', 'answer');

        self::assertSame($saves, $this->trackerStore()->saves);
        self::assertCount($trackers, $this->trackerStore()->forStore(0));
        self::assertCount(1, $this->knownTrackers()->declareCalls, 'no entry is left to declare');
    }

    public function testABodyOfAnotherShapeIsRefused(): void
    {
        try {
            $this->trackersSave()->save($this->contractBody('items', 'trackers', 'invalid', 'body'), 'admin');
            self::fail('The body was taken.');
        } catch (InvalidWizardRequestException $refusal) {
            $this->assertContract(['error' => $refusal->getReason()], 'items', 'trackers', 'invalid', 'answer');
        }
        self::assertSame(0, $this->trackerStore()->saves);
    }

    public function testClassifyingWithNoAdminUserToNameStoresNothing(): void
    {
        $body = $this->contractBody('items', 'trackers', 'save', 'body');

        try {
            $this->trackersSave()->save($body, ' ');
            self::fail('The save was not refused.');
        } catch (InvalidWizardRequestException $refusal) {
            self::assertSame(TrackersSave::REASON_ACTOR, $refusal->getReason());
        }

        self::assertSame(0, $this->trackerStore()->saves);
        self::assertSame([], $this->knownTrackers()->declareCalls);
        self::assertSame([], $this->inbox()->declared);
    }

    public function testAKnownKeySentTwiceAnswersTheSameBothTimes(): void
    {
        $answer = $this->trackersSave()->save(['known' => ['cookie:_ads_click', 'cookie:_ads_click']], '');

        self::assertSame(
            [
                ['key' => 'cookie:_ads_click', 'outcome' => 'saved', 'reason' => null],
                ['key' => 'cookie:_ads_click', 'outcome' => 'saved', 'reason' => null],
            ],
            $answer['outcomes']['known']
        );
        self::assertCount(1, $this->knownTrackers()->declareCalls[0] ?? []);
    }

    public function testAMovedTrackerThatNoLongerExistsIsRefused(): void
    {
        $answer = $this->trackersSave()->save(['declared' => [['id' => 404, 'category' => 'marketing']]], '');

        self::assertSame(
            [['id' => 404, 'outcome' => 'refused', 'reason' => 'unknown_tracker']],
            $answer['outcomes']['declared']
        );
    }
}
