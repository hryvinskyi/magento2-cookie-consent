<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Unit\Model\Guard;

use Hryvinskyi\CookieConsent\Api\Data\ConsentModel;
use Hryvinskyi\CookieConsent\Api\Data\Evidence;
use Hryvinskyi\CookieConsent\Api\Data\GuardMode;
use Hryvinskyi\CookieConsent\Api\Data\PolicyInterface;
use Hryvinskyi\CookieConsent\Api\Data\StorageKind;
use Hryvinskyi\CookieConsent\Api\Exception\PolicyUnavailableException;
use Hryvinskyi\CookieConsent\Api\Exception\PolicyUnavailableReason;
use Hryvinskyi\CookieConsent\Model\Guard\CookieGuard;
use Hryvinskyi\CookieConsent\Model\Guard\CookieGuardInterface;
use Hryvinskyi\CookieConsent\Model\Guard\CookieModeInterface;
use Hryvinskyi\CookieConsent\Model\Guard\GuardedMode;
use Hryvinskyi\CookieConsent\Model\Guard\LetUnknownThrough;
use Hryvinskyi\CookieConsent\Model\Guard\TreatUnknownAsCategory;
use Hryvinskyi\CookieConsent\Model\Guard\Unguarded;
use Hryvinskyi\CookieConsent\Test\Unit\Fake\ConsentActivityFake;
use Hryvinskyi\CookieConsent\Test\Unit\Fake\ConsentSettingsFake;
use Hryvinskyi\CookieConsent\Test\Unit\Fake\LoggerFake;
use Hryvinskyi\CookieConsent\Test\Unit\Fake\PolicyCategoryFactoryFake;
use Hryvinskyi\CookieConsent\Test\Unit\Fake\PolicyFactoryFake;
use Hryvinskyi\CookieConsent\Test\Unit\Fake\StorefrontPolicyFake;
use Hryvinskyi\CookieConsent\Test\Unit\Model\Guard\Fake\CurrentStoreFake;
use Hryvinskyi\CookieConsent\Test\Unit\Model\Guard\Fake\DeclaredMatcherFake;
use Hryvinskyi\CookieConsent\Test\Unit\Model\Guard\Fake\ExemptNamesFake;
use Hryvinskyi\CookieConsent\Test\Unit\Model\Guard\Fake\GuardSettingsFake;
use Hryvinskyi\CookieConsent\Test\Unit\Model\Guard\Fake\ObservationReporterFake;
use Hryvinskyi\CookieConsent\Test\Unit\Model\Guard\Fake\RequestPathFake;
use Hryvinskyi\CookieConsent\Test\Unit\Model\Guard\Fake\VisitorConsentFake;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * The guard as the container composes it — the three modes keyed by their values, the two guarded ones sharing
 * the declared-name rules and differing in their rule for an undeclared name — against fakes of what it reads
 */
class CookieGuardTest extends TestCase
{
    private const SESSION = 'PHPSESSID';
    private const CONSENT = 'hryvinskyi_cookie_consent';
    private const STORE = 3;

    /**
     * @var ConsentSettingsFake
     */
    private ConsentSettingsFake $consentSettings;

    /**
     * Whether the guard decides in a test request, with test mode on
     *
     * @var bool
     */
    private bool $testRequest = false;

    /**
     * @var GuardSettingsFake
     */
    private GuardSettingsFake $guardSettings;

    /**
     * @var CurrentStoreFake
     */
    private CurrentStoreFake $store;

    /**
     * @var DeclaredMatcherFake
     */
    private DeclaredMatcherFake $declared;

    /**
     * @var VisitorConsentFake
     */
    private VisitorConsentFake $consent;

    /**
     * @var ObservationReporterFake
     */
    private ObservationReporterFake $reporter;

    /**
     * @var StorefrontPolicyFake
     */
    private StorefrontPolicyFake $policies;

    /**
     * @var LoggerFake
     */
    private LoggerFake $logger;

    protected function setUp(): void
    {
        $this->consentSettings = new ConsentSettingsFake();
        $this->guardSettings = new GuardSettingsFake();
        $this->store = new CurrentStoreFake(self::STORE);
        $this->declared = new DeclaredMatcherFake([
            ['form_key', StorageKind::Cookie, 'necessary', true],
            ['_ga', StorageKind::Cookie, 'statistics'],
            ['_ga_*', StorageKind::Cookie, 'statistics'],
            ['_fbp', StorageKind::Cookie, 'marketing'],
            ['pref_lang', StorageKind::Cookie, 'preferences'],
            ['_fbp_local', StorageKind::LocalStorage, 'necessary'],
            ['odd_required', StorageKind::Cookie, 'marketing', true],
        ]);
        $this->consent = new VisitorConsentFake(['necessary']);
        $this->reporter = new ObservationReporterFake();
        $this->policies = new StorefrontPolicyFake($this->policy());
        $this->logger = new LoggerFake();
    }

    public function testWithTheModuleOffEverythingIsWrittenAndNothingBehindTheModesIsAsked(): void
    {
        $this->consentSettings->enabled = false;
        $guard = $this->guard();

        foreach (['_fbp', 'undeclared_name', self::SESSION, 'form_key'] as $name) {
            self::assertTrue($guard->allows($name), $name);
        }
        self::assertSame([], $this->guardSettings->modeReads, 'The mode is not read.');
        $this->assertNothingAsked();
    }

    public function testWithTheModuleOffATestRequestIsGuardedByTheStoresMode(): void
    {
        $this->consentSettings->enabled = false;
        $this->testRequest = true;
        $this->guardSettings->mode = GuardMode::Off;
        $guard = $this->guard();

        self::assertTrue($guard->allows('_fbp'));
        self::assertSame([self::STORE], $this->guardSettings->modeReads, 'The mode decides.');
    }

    public function testWithTheModeOffEverythingIsWrittenAndNothingIsAskedOrReported(): void
    {
        $this->guardSettings->mode = GuardMode::Off;
        $guard = $this->guard();

        foreach (['_fbp', 'undeclared_name', 'form_key'] as $name) {
            self::assertTrue($guard->allows($name), $name);
        }
        self::assertSame([self::STORE, self::STORE, self::STORE], $this->guardSettings->modeReads);
        $this->assertNothingAsked();
    }

    /**
     * @return array<string, array{GuardMode}>
     */
    public static function guardedModes(): array
    {
        return ['declared' => [GuardMode::Declared], 'strict' => [GuardMode::Strict]];
    }

    #[DataProvider('guardedModes')]
    public function testTheSessionCookieAndTheConsentCookieAreWrittenWithEverythingRefused(GuardMode $mode): void
    {
        $this->guardSettings->mode = $mode;
        $this->consent->allowed = [];
        $this->declared->trackers[] = [self::SESSION, StorageKind::Cookie, 'marketing'];
        $guard = $this->guard();

        self::assertTrue($guard->allows(self::SESSION));
        self::assertTrue($guard->allows(self::CONSENT));
        $this->assertNothingAsked();
    }

    #[DataProvider('guardedModes')]
    public function testADeclaredCookieIsWrittenExactlyWhenTheConsentAllowsItsCategory(GuardMode $mode): void
    {
        $this->guardSettings->mode = $mode;
        $this->consent->allowed = ['necessary', 'statistics'];
        $guard = $this->guard();

        self::assertTrue($guard->allows('_ga'), 'An allowed category.');
        self::assertTrue($guard->allows('_ga_ABC123'), 'An allowed category, through a wildcard.');
        self::assertFalse($guard->allows('_fbp'), 'A refused category.');
        self::assertFalse($guard->allows('pref_lang'), 'Another refused category.');
        self::assertSame(
            $mode === GuardMode::Declared,
            $guard->allows('_fbp_local'),
            'Only cookie trackers decide a cookie: a storage key of that name leaves it unknown.'
        );
        self::assertSame(['_fbp_local'], $this->reportedNames());
        self::assertSame([], $this->logger->records);
    }

    #[DataProvider('guardedModes')]
    public function testATrackerThePlatformNeedsIsWrittenWithoutAskingTheConsent(GuardMode $mode): void
    {
        $this->guardSettings->mode = $mode;
        $this->consent->allowed = [];
        $guard = $this->guard();

        self::assertTrue($guard->allows('form_key'));
        self::assertTrue($guard->allows('odd_required'));
        self::assertSame(0, $this->consent->reads);
        self::assertSame([], $this->reporter->reports);
    }

    public function testUnderTheDeclaredModeAnUnknownNameIsWrittenAndReportedAsSeenByTheServer(): void
    {
        $this->guardSettings->mode = GuardMode::Declared;
        $guard = $this->guard(new RequestPathFake('/checkout/cart/add/'));

        self::assertTrue($guard->allows('undeclared_name'));
        self::assertSame(
            [[
                'storeId' => self::STORE,
                'names' => ['undeclared_name'],
                'kind' => StorageKind::Cookie,
                'evidence' => Evidence::Server,
                'path' => '/checkout/cart/add/',
                'initiator' => '',
            ]],
            $this->reporter->reports
        );
        self::assertSame(0, $this->consent->reads, 'An unknown name is let through without reading the consent.');
    }

    public function testUnderTheStrictModeAnUnknownNameIsTheLastActiveCategoryByDefault(): void
    {
        $this->consent->allowed = ['necessary', 'preferences', 'statistics'];
        $refused = $this->guard();

        self::assertFalse($refused->allows('undeclared_name'), 'The last category, marketing, is refused.');
        self::assertSame(['undeclared_name'], $this->reportedNames());
        self::assertSame([self::STORE], $this->policies->asked);

        $this->consent->allowed = ['necessary', 'marketing'];

        self::assertTrue($this->guard()->allows('undeclared_name'), 'Once marketing is allowed it is written.');
        self::assertSame(['undeclared_name', 'undeclared_name'], $this->reportedNames(), 'Reported both times.');
    }

    public function testUnderTheStrictModeAConfiguredCategoryIsUsed(): void
    {
        $this->guardSettings->unknown = 'statistics';
        $this->consent->allowed = ['necessary', 'statistics'];

        self::assertTrue($this->guard()->allows('undeclared_name'));

        $this->consent->allowed = ['necessary', 'marketing'];

        self::assertFalse($this->guard()->allows('undeclared_name'));
    }

    /**
     * @return array<string, array{string}>
     */
    public static function failingCollaborators(): array
    {
        return [
            'the consent reader' => ['consent'],
            'the matcher index' => ['matcher'],
            'the reporter' => ['reporter'],
            'the policy reader' => ['policy'],
            'the store resolution' => ['store'],
        ];
    }

    #[DataProvider('failingCollaborators')]
    public function testAThrowingCollaboratorEndsInAWriteAndOneLogLineForTheRequest(string $failing): void
    {
        $failure = new PolicyUnavailableException(PolicyUnavailableReason::InvalidPolicy, self::STORE);
        $this->consent->allowed = ['necessary'];
        self::assertFalse($this->guard()->allows('undeclared_name'), 'Without a failure the name is refused.');
        $this->logger = new LoggerFake();
        match ($failing) {
            'consent' => $this->consent->failure = $failure,
            'matcher' => $this->declared->failure = $failure,
            'reporter' => $this->reporter->failure = $failure,
            'policy' => $this->policies = $this->failingPolicies($failure),
            'store' => $this->store->failure = $failure,
            default => self::fail('No collaborator is named ' . $failing),
        };
        $guard = $this->guard();

        self::assertTrue($guard->allows('undeclared_name'), 'An unknown name the strict mode would refuse.');
        self::assertTrue($guard->allows('another_name'));
        self::assertTrue($guard->allows('third_name'));

        self::assertCount(1, $this->logger->records, 'One line however many decisions fail in the request.');
        $record = $this->logger->records[0];
        self::assertSame('error', $record['level']);
        self::assertSame(PolicyUnavailableException::class, $record['context']['exception_class'] ?? null);
        self::assertArrayNotHasKey('exception', $record['context'], 'The message is never logged.');

        $guard->_resetState();
        $guard->allows('undeclared_name');

        self::assertCount(2, $this->logger->records, 'The next request logs its own first failure.');
    }

    public function testAModeWithoutAnItemEndsInAWriteAndALogLine(): void
    {
        $guard = new CookieGuard(
            $this->store,
            new ConsentActivityFake($this->consentSettings, $this->testRequest, $this->testRequest),
            $this->guardSettings,
            $this->logger,
            [GuardMode::Off->value => new Unguarded()]
        );

        self::assertTrue($guard->allows('_fbp'));
        self::assertCount(1, $this->logger->records);
        self::assertSame(\LogicException::class, $this->logger->records[0]['context']['exception_class'] ?? null);
    }

    public function testACookieWrittenWhileADecisionIsMadeIsWrittenWithoutADecisionOfItsOwn(): void
    {
        $inner = new class implements CookieModeInterface {
            /**
             * @var CookieGuardInterface|null
             */
            public ?CookieGuardInterface $guard = null;

            /** @var list<bool> */
            public array $innerAnswers = [];

            public function allows(string $name, int $storeId): bool
            {
                if ($this->guard !== null) {
                    $this->innerAnswers[] = $this->guard->allows('written_by_the_decision');
                }

                return false;
            }
        };
        $guard = new CookieGuard(
            $this->store,
            new ConsentActivityFake($this->consentSettings, $this->testRequest, $this->testRequest),
            $this->guardSettings,
            $this->logger,
            [GuardMode::Strict->value => $inner]
        );
        $inner->guard = $guard;

        self::assertFalse($guard->allows('_fbp'));
        self::assertSame([true], $inner->innerAnswers);
        self::assertFalse($guard->allows('_fbp'), 'The next decision is made again.');
    }

    private function guard(?RequestPathFake $path = null): CookieGuard
    {
        $exempt = new ExemptNamesFake([self::SESSION, self::CONSENT]);
        $path ??= new RequestPathFake();

        return new CookieGuard(
            $this->store,
            new ConsentActivityFake($this->consentSettings, $this->testRequest, $this->testRequest),
            $this->guardSettings,
            $this->logger,
            [
                GuardMode::Off->value => new Unguarded(),
                GuardMode::Declared->value => new GuardedMode(
                    $exempt,
                    $this->declared,
                    $this->consent,
                    $this->reporter,
                    $path,
                    new LetUnknownThrough()
                ),
                GuardMode::Strict->value => new GuardedMode(
                    $exempt,
                    $this->declared,
                    $this->consent,
                    $this->reporter,
                    $path,
                    new TreatUnknownAsCategory($this->guardSettings, $this->policies, $this->consent)
                ),
            ]
        );
    }

    private function assertNothingAsked(): void
    {
        self::assertSame(0, $this->declared->reads, 'The matcher is not asked.');
        self::assertSame(0, $this->consent->reads, 'The consent is not read.');
        self::assertSame([], $this->reporter->reports, 'Nothing is reported.');
        self::assertSame([], $this->policies->asked, 'The policy is not read.');
        self::assertSame([], $this->logger->records);
    }

    /**
     * @return list<string>
     */
    private function reportedNames(): array
    {
        $names = [];
        foreach ($this->reporter->reports as $report) {
            foreach ($report['names'] as $name) {
                $names[] = $name;
            }
        }

        return $names;
    }

    private function policy(): PolicyInterface
    {
        $categories = new PolicyCategoryFactoryFake();

        return (new PolicyFactoryFake())->create(ConsentModel::OptIn, 7, 31536000, [
            $categories->create('necessary', true, 'Necessary', ''),
            $categories->create('preferences', false, 'Preferences', ''),
            $categories->create('statistics', false, 'Statistics', ''),
            $categories->create('marketing', false, 'Marketing', ''),
        ]);
    }

    private function failingPolicies(\Throwable $failure): StorefrontPolicyFake
    {
        return new class ($this->policy(), $failure) extends StorefrontPolicyFake {
            public function __construct(PolicyInterface $policy, private readonly \Throwable $failure)
            {
                parent::__construct($policy);
            }

            public function forStore(int $storeId): PolicyInterface
            {
                $this->asked[] = $storeId;

                throw $this->failure;
            }
        };
    }
}
