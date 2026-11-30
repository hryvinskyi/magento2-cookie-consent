<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Unit\Model\Record\Recorder;

use Hryvinskyi\CookieConsent\Api\ConsentRecorderInterface;
use Hryvinskyi\CookieConsent\Api\Data\ConsentModel;
use Hryvinskyi\CookieConsent\Api\Data\ConsentRecordInterface;
use Hryvinskyi\CookieConsent\Api\Data\DecisionMethod;
use Hryvinskyi\CookieConsent\Api\Data\DecisionSource;
use Hryvinskyi\CookieConsent\Api\Data\PolicyInterface;
use Hryvinskyi\CookieConsent\Model\Client\ClientThrottle;
use Hryvinskyi\CookieConsent\Model\Consent\CategoryCodeGrammar;
use Hryvinskyi\CookieConsent\Model\Consent\ConsentIdGrammar;
use Hryvinskyi\CookieConsent\Model\Consent\DecisionPolicy;
use Hryvinskyi\CookieConsent\Model\Record\ConsentDecision;
use Hryvinskyi\CookieConsent\Model\Record\ConsentRecorder;
use Hryvinskyi\CookieConsent\Model\Record\DecisionParser;
use Hryvinskyi\CookieConsent\Model\Record\PagePath;
use Hryvinskyi\CookieConsent\Model\Record\Recorder\DecisionField;
use Hryvinskyi\CookieConsent\Model\Snapshot\SnapshotHash;
use Hryvinskyi\CookieConsent\Test\Unit\Fake\ConsentActivityFake;
use Hryvinskyi\CookieConsent\Test\Unit\Fake\ConsentSettingsFake;
use Hryvinskyi\CookieConsent\Test\Unit\Fake\ConsentStateFactoryFake;
use Hryvinskyi\CookieConsent\Test\Unit\Fake\PolicyCategoryFactoryFake;
use Hryvinskyi\CookieConsent\Test\Unit\Fake\PolicyFactoryFake;
use Hryvinskyi\CookieConsent\Test\Unit\Fake\RequestFake;
use Hryvinskyi\CookieConsent\Test\Unit\Model\Record\Fake\ConsentRecordFactoryFake;
use Hryvinskyi\CookieConsent\Test\Unit\Model\Record\Recorder\Fake\CookieIssuerFake;
use Hryvinskyi\CookieConsent\Test\Unit\Model\Record\Recorder\Fake\EventManagerFake;
use Hryvinskyi\CookieConsent\Test\Unit\Model\Record\Recorder\Fake\FingerprintFake;
use Hryvinskyi\CookieConsent\Test\Unit\Model\Record\Recorder\Fake\ParsedDecisionFactoryFake;
use Hryvinskyi\CookieConsent\Test\Unit\Model\Record\Recorder\Fake\ReceiptFactoryFake;
use Hryvinskyi\CookieConsent\Test\Unit\Model\Record\Recorder\Fake\RecordSettingsFake;
use Hryvinskyi\CookieConsent\Test\Unit\Model\Record\Recorder\Fake\RecordStoreFake;
use Hryvinskyi\CookieConsent\Test\Unit\Model\Record\Recorder\Fake\RefusalsFake;
use Hryvinskyi\CookieConsent\Test\Unit\Model\Record\Recorder\Fake\Refused;
use Hryvinskyi\CookieConsent\Test\Unit\Model\Record\Recorder\Fake\SnapshotPoliciesFake;
use Hryvinskyi\CookieConsent\Test\Unit\Model\Record\Recorder\Fake\RateLimiterFake;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * Recording a decision against fakes of every port: each step's answer, and that nothing after a refusal runs
 *
 * @phpstan-type Fields array{method?: string, codes?: list<string>, revision?: int, decidedAt?: int}
 */
class ConsentRecorderTest extends TestCase
{
    private const STORE = 1;
    private const ID = '3f2b8a5e-9c1d-4e7a-b1f0-2d6c8e4a7b90';
    private const OTHER_ID = '7c9e6679-7425-40de-944b-e07fc1f90ae7';
    private const HASH = 'a3f1c2d4e5b6978812ab34cd56ef7890a1b2c3d4e5f60718293a4b5c6d7e8f90';
    private const OLD_HASH = '0000000000000000000000000000000000000000000000000000000000000abc';
    private const NOW = 1794528000;
    private const LIFETIME = 15552000;
    private const REVISION = 7;
    private const CODES = ['necessary', 'preferences', 'statistics', 'marketing'];

    /**
     * @var RequestFake
     */
    private RequestFake $request;
    /**
     * @var ConsentSettingsFake
     */
    private ConsentSettingsFake $settings;

    /**
     * Whether the decision arrives in a test request, with test mode on
     *
     * @var bool
     */
    private bool $testRequest = false;
    /**
     * @var RecordSettingsFake
     */
    private RecordSettingsFake $recordSettings;
    /**
     * @var FingerprintFake
     */
    private FingerprintFake $fingerprint;
    /**
     * @var RateLimiterFake
     */
    private RateLimiterFake $throttle;
    /**
     * @var SnapshotPoliciesFake
     */
    private SnapshotPoliciesFake $snapshots;
    /**
     * @var RecordStoreFake
     */
    private RecordStoreFake $store;
    /**
     * @var EventManagerFake
     */
    private EventManagerFake $events;
    /**
     * @var CookieIssuerFake
     */
    private CookieIssuerFake $issuer;

    protected function setUp(): void
    {
        $this->request = new RequestFake(self::STORE, null, false, self::NOW);
        $this->settings = new ConsentSettingsFake();
        $this->recordSettings = new RecordSettingsFake(12, 345);
        $this->fingerprint = new FingerprintFake('Agent/1.0', 'client-subject', '203.0.113.0');
        $this->throttle = new RateLimiterFake();
        $this->snapshots = new SnapshotPoliciesFake([
            self::STORE => [
                self::HASH => $this->policy(self::REVISION, self::HASH),
                self::OLD_HASH => $this->policy(self::REVISION - 1, self::OLD_HASH),
            ],
        ]);
        $this->store = new RecordStoreFake();
        $this->events = new EventManagerFake();
        $this->issuer = new CookieIssuerFake();
    }

    public function testAValidDecisionIsRecordedAnnouncedAndAnsweredWithItsReceipt(): void
    {
        $receipt = $this->recorder()->record($this->decision());

        self::assertSame(self::ID, $receipt->getConsentId());
        self::assertSame(self::NOW, $receipt->getRecordedAt());
        self::assertCount(1, $this->store->rows);
        self::assertCount(1, $this->events->dispatched);
        self::assertSame(ConsentRecorderInterface::EVENT_RECORDED, $this->events->dispatched[0]['name']);
        self::assertSame($this->store->rows[self::ID], $this->events->dispatched[0]['data']['record']);
        self::assertCount(1, $this->issuer->issued);
    }

    public function testTheRecordHoldsWhatTheServerDerivedTheServersTimeAndTheCallersFingerprint(): void
    {
        $this->recorder()->record($this->decision(codes: ['statistics', 'necessary']));

        $record = $this->stored();
        self::assertSame(self::STORE, $record->getStoreId());
        self::assertSame(self::HASH, $record->getPolicyHash());
        self::assertSame(self::REVISION, $record->getRevision());
        self::assertSame(DecisionMethod::Custom, $record->getMethod());
        self::assertSame(['necessary', 'statistics'], $record->getGrantedCodes(), 'Granted in the policy\'s order.');
        self::assertSame(self::NOW - 10, $record->getDecidedAt());
        self::assertSame(self::NOW, $record->getRecordedAt());
        self::assertSame('203.0.113.0', $record->getIp());
        self::assertSame('Agent/1.0', $record->getUserAgent());
        self::assertNull($record->getReplacesId());
    }

    public function testTheRecordHoldsWhereTheBrowserSaysTheDecisionWasMade(): void
    {
        $decision = new ConsentDecision(
            self::ID,
            null,
            'custom',
            ['necessary', 'statistics'],
            self::REVISION,
            self::NOW - 10,
            self::HASH,
            'declaration',
            '/cookie-policy'
        );

        $this->recorder()->record($decision);

        self::assertSame(DecisionSource::Declaration, $this->store->rows[self::ID]->getSource());
        self::assertSame('/cookie-policy', $this->store->rows[self::ID]->getPage());
    }

    public function testADecisionFromAnOlderScriptIsRecordedWithAnUnknownSourceAndNoPage(): void
    {
        $this->recorder()->record($this->decision());

        self::assertSame(DecisionSource::Unknown, $this->store->rows[self::ID]->getSource());
        self::assertSame('', $this->store->rows[self::ID]->getPage());
    }

    public function testAnOrdinaryRequestsRecordIsNotATestRecord(): void
    {
        $this->recorder()->record($this->decision());

        self::assertFalse($this->stored()->isTest());
    }

    public function testATestRequestsDecisionIsRecordedAsATestRecordOnAStoreWhereTheBannerIsOff(): void
    {
        $this->settings->disabledStores = [self::STORE];
        $this->testRequest = true;

        $this->recorder()->record($this->decision());

        self::assertTrue($this->stored()->isTest());
    }

    public function testOnAStoreWhereConsentIsNotManagedNothingElseHappens(): void
    {
        $this->settings->disabledStores = [self::STORE];

        $this->assertRefused(404, null, fn () => $this->recorder()->record($this->decision()));

        $this->assertNothingAfterTheThrottle();
        self::assertSame([], $this->throttle->hits);
    }

    public function testTheAdminStoreIsNeverAStoreConsentIsManagedOn(): void
    {
        $this->request->storeId = 0;

        $this->assertRefused(404, null, fn () => $this->recorder()->record($this->decision()));

        self::assertSame([], $this->throttle->hits);
    }

    public function testAMalformedFieldIsRefusedByNameBeforeTheThrottleCounts(): void
    {
        $this->assertRefused(
            400,
            DecisionField::Method,
            fn () => $this->recorder()->record($this->decision(method: 'accept_everything'))
        );

        self::assertSame([], $this->throttle->hits);
        $this->assertNothingAfterTheThrottle();
    }

    public function testTheCallerIsCountedThenTheStoreWithTheirLimitsInAWindowOfAMinute(): void
    {
        $this->recorder()->record($this->decision());

        self::assertSame(
            [
                ['bucket' => 'decision_client', 'subject' => 'client-subject', 'limit' => 12, 'window' => 60],
                ['bucket' => 'decision_store', 'subject' => '1', 'limit' => 345, 'window' => 60],
            ],
            $this->throttle->hits
        );
    }

    public function testACallerOverItsLimitIsRefusedAndNotCountedAgainstTheStore(): void
    {
        $this->throttle->refusing = [ConsentRecorder::CLIENT_BUCKET];

        $this->assertRefused(429, null, fn () => $this->recorder()->record($this->decision()));

        self::assertCount(1, $this->throttle->hits);
        $this->assertNothingAfterTheThrottle();
    }

    public function testAStoreOverItsLimitIsRefusedBeforeTheSnapshotIsAskedFor(): void
    {
        $this->throttle->refusing = [ConsentRecorder::STORE_BUCKET];

        $this->assertRefused(429, null, fn () => $this->recorder()->record($this->decision()));

        self::assertCount(2, $this->throttle->hits);
        $this->assertNothingAfterTheThrottle();
    }

    public function testAHashThisStoreHoldsNoSnapshotForIsRetryLaterAndNothingIsWritten(): void
    {
        $this->snapshots->policies = [2 => [self::HASH => $this->policy(self::REVISION, self::HASH)]];

        $refused = $this->assertRefused(503, null, fn () => $this->recorder()->record($this->decision()));

        self::assertSame(300, $refused->retryAfter);
        self::assertSame([['store' => self::STORE, 'hash' => self::HASH]], $this->snapshots->lookups);
        $this->assertNothingWritten();
    }

    /**
     * @param Fields $fields
     * @param DecisionField $field
     */
    #[DataProvider('notTheDecisionThePolicyYields')]
    public function testADecisionThatIsNotTheOneTheSnapshotsPolicyYieldsIsRefused(
        array $fields,
        DecisionField $field
    ): void {
        $this->assertRefused(400, $field, fn () => $this->recorder()->record($this->decision(...$fields)));

        $this->assertNothingWritten();
    }

    /**
     * @return array<string, array{Fields, DecisionField}>
     */
    public static function notTheDecisionThePolicyYields(): array
    {
        return [
            'accept all with a code missing' => [
                ['method' => 'accept_all', 'codes' => ['necessary', 'preferences', 'statistics']],
                DecisionField::Codes,
            ],
            'reject all with an extra code' => [
                ['method' => 'reject_all', 'codes' => ['necessary', 'marketing']],
                DecisionField::Codes,
            ],
            'custom without the essential code' => [
                ['method' => 'custom', 'codes' => ['statistics']],
                DecisionField::Codes,
            ],
            'custom with a code the policy does not hold' => [
                ['method' => 'custom', 'codes' => ['necessary', 'advertising']],
                DecisionField::Codes,
            ],
            'withdraw that keeps a category' => [
                ['method' => 'withdraw', 'codes' => ['necessary', 'statistics']],
                DecisionField::Codes,
            ],
            'decided 301 seconds ahead of the server' => [
                ['decidedAt' => self::NOW + 301],
                DecisionField::DecidedAt,
            ],
            'decided as long ago as the policy\'s lifetime' => [
                ['decidedAt' => self::NOW - self::LIFETIME],
                DecisionField::DecidedAt,
            ],
            'a revision that is not the snapshot\'s' => [
                ['revision' => self::REVISION + 1],
                DecisionField::Revision,
            ],
        ];
    }

    /**
     * @param Fields $fields
     * @param list<string> $granted
     */
    #[DataProvider('theDecisionThePolicyYields')]
    public function testADecisionThePolicyYieldsIsRecordedWithTheCodesItGrants(array $fields, array $granted): void
    {
        $this->recorder()->record($this->decision(...$fields));

        self::assertSame($granted, $this->stored()->getGrantedCodes());
    }

    /**
     * @return array<string, array{Fields, list<string>}>
     */
    public static function theDecisionThePolicyYields(): array
    {
        return [
            'accept all, the codes in another order' => [
                ['method' => 'accept_all', 'codes' => ['marketing', 'necessary', 'statistics', 'preferences']],
                self::CODES,
            ],
            'reject all' => [['method' => 'reject_all', 'codes' => ['necessary']], ['necessary']],
            'the privacy signal' => [['method' => 'gpc', 'codes' => ['necessary']], ['necessary']],
            'custom, the codes in another order' => [
                ['method' => 'custom', 'codes' => ['marketing', 'necessary', 'preferences']],
                ['necessary', 'preferences', 'marketing'],
            ],
            'decided exactly the clock skew ahead' => [['decidedAt' => self::NOW + 300], ['necessary', 'statistics']],
            'decided a second less than the lifetime ago' => [
                ['decidedAt' => self::NOW - self::LIFETIME + 1],
                ['necessary', 'statistics'],
            ],
        ];
    }

    public function testAReplayIsAnsweredWithTheFirstReceiptAndAnnouncedOnlyOnce(): void
    {
        $first = $this->recorder()->record($this->decision());
        $this->request->now = self::NOW + 60;
        $second = $this->recorder()->record($this->decision());
        $this->request->now = self::NOW + 120;
        $third = $this->recorder()->record($this->decision());

        self::assertSame(self::NOW, $first->getRecordedAt());
        self::assertSame(self::NOW, $second->getRecordedAt(), 'A replay gets the first call\'s time.');
        self::assertSame(self::NOW, $third->getRecordedAt());
        self::assertSame(self::ID, $third->getConsentId());
        self::assertCount(1, $this->store->rows);
        self::assertCount(1, $this->events->dispatched, 'Only the call that wrote the row announces it.');
        self::assertSame($this->store->rows[self::ID], $this->events->dispatched[0]['data']['record']);
        self::assertCount(3, $this->issuer->issued, 'A replay sets the cookie again.');
    }

    public function testTheSameIdWithAnotherDecisionIsAConflictAndNeitherAnnouncedNorSetAsACookie(): void
    {
        $this->recorder()->record($this->decision());

        $this->assertRefused(
            409,
            null,
            fn () => $this->recorder()->record($this->decision(method: 'reject_all', codes: ['necessary']))
        );

        self::assertCount(1, $this->events->dispatched);
        self::assertCount(1, $this->issuer->issued);
        self::assertSame(['necessary', 'statistics'], $this->stored()->getGrantedCodes(), 'The row is unchanged.');
    }

    public function testTheSameIdNamingAnotherReplacedConsentIsAConflict(): void
    {
        $this->recorder()->record($this->decision());

        $this->assertRefused(
            409,
            null,
            fn () => $this->recorder()->record($this->decision(replacesId: self::OTHER_ID))
        );
    }

    public function testADecisionForAnOlderRevisionWhoseSnapshotIsStoredIsStillRecorded(): void
    {
        $receipt = $this->recorder()->record($this->decision(revision: self::REVISION - 1, policyHash: self::OLD_HASH));

        self::assertSame(self::ID, $receipt->getConsentId());
        self::assertSame(self::REVISION - 1, $this->stored()->getRevision());
        self::assertSame(self::OLD_HASH, $this->stored()->getPolicyHash());
    }

    public function testAReplacedConsentNobodyRecordedIsAccepted(): void
    {
        $this->recorder()->record($this->decision(replacesId: self::OTHER_ID));

        self::assertSame(self::OTHER_ID, $this->stored()->getReplacesId());
    }

    public function testTheCookieIsAskedForWithTheReDecidedStateAndTheSnapshotPolicysLifetime(): void
    {
        $this->recorder()->record($this->decision(codes: ['statistics', 'necessary']));

        self::assertCount(1, $this->issuer->issued);
        $issued = $this->issuer->issued[0];
        self::assertSame(self::STORE, $issued['store']);
        self::assertSame(self::LIFETIME, $issued['lifetime']);
        self::assertSame(self::ID, $issued['state']->getId());
        self::assertSame(self::REVISION, $issued['state']->getRevision());
        self::assertSame(self::NOW - 10, $issued['state']->getDecidedAt());
        self::assertSame(['necessary', 'statistics'], $issued['state']->getGrantedCodes());
    }

    /**
     * Assert the call is refused with this status and field; returns the refusal
     *
     * @param int $status
     * @param DecisionField|null $field
     * @param callable(): mixed $call
     * @return Refused
     */
    private function assertRefused(int $status, ?DecisionField $field, callable $call): Refused
    {
        try {
            $call();
        } catch (Refused $refused) {
            self::assertSame($status, $refused->status);
            self::assertSame($field, $refused->field);

            return $refused;
        }
        self::fail('The decision was not refused.');
    }

    private function assertNothingAfterTheThrottle(): void
    {
        self::assertSame([], $this->snapshots->lookups);
        $this->assertNothingWritten();
    }

    private function assertNothingWritten(): void
    {
        self::assertSame([], $this->store->asked);
        self::assertSame([], $this->events->dispatched);
        self::assertSame([], $this->issuer->issued);
    }

    private function stored(): ConsentRecordInterface
    {
        self::assertArrayHasKey(self::ID, $this->store->rows);

        return $this->store->rows[self::ID];
    }

    /**
     * @param list<string> $codes
     */
    private function decision(
        string $consentId = self::ID,
        ?string $replacesId = null,
        string $method = 'custom',
        array $codes = ['necessary', 'statistics'],
        int $revision = self::REVISION,
        int $decidedAt = self::NOW - 10,
        string $policyHash = self::HASH
    ): ConsentDecision {
        return new ConsentDecision($consentId, $replacesId, $method, $codes, $revision, $decidedAt, $policyHash);
    }

    private function policy(int $revision, string $hash): PolicyInterface
    {
        $categories = new PolicyCategoryFactoryFake();
        $built = [];
        foreach (self::CODES as $code) {
            $built[] = $categories->create($code, $code === 'necessary', $code, '');
        }

        return (new PolicyFactoryFake())->create(ConsentModel::OptIn, $revision, self::LIFETIME, $built, $hash);
    }

    private function recorder(): ConsentRecorder
    {
        return new ConsentRecorder(
            $this->request,
            new ConsentActivityFake($this->settings, $this->testRequest, $this->testRequest),
            new DecisionParser(
                new ConsentIdGrammar(),
                new CategoryCodeGrammar(),
                new SnapshotHash(),
                new ParsedDecisionFactoryFake(),
                new PagePath()
            ),
            $this->fingerprint,
            $this->recordSettings,
            new ClientThrottle($this->throttle),
            $this->snapshots,
            $this->request,
            new DecisionPolicy(new ConsentStateFactoryFake(), new CategoryCodeGrammar()),
            new ConsentRecordFactoryFake(),
            $this->store,
            $this->events,
            $this->issuer,
            new ReceiptFactoryFake(),
            new RefusalsFake()
        );
    }
}
