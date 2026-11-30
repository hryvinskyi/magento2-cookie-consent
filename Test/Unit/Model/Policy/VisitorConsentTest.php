<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Unit\Model\Policy;

use Hryvinskyi\CookieConsent\Api\Data\ConsentModel;
use Hryvinskyi\CookieConsent\Api\Data\DecisionMethod;
use Hryvinskyi\CookieConsent\Api\Data\PolicyInterface;
use Hryvinskyi\CookieConsent\Model\Consent\ConsentCookieCodec;
use Hryvinskyi\CookieConsent\Model\Consent\ConsentJudge;
use Hryvinskyi\CookieConsent\Model\Policy\VisitorConsent;
use Hryvinskyi\CookieConsent\Test\Unit\Fake\ConsentFactoryFake;
use Hryvinskyi\CookieConsent\Test\Unit\Fake\ConsentActivityFake;
use Hryvinskyi\CookieConsent\Test\Unit\Fake\ConsentSettingsFake;
use Hryvinskyi\CookieConsent\Test\Unit\Fake\ConsentStateFactoryFake;
use Hryvinskyi\CookieConsent\Test\Unit\Fake\PolicyCategoryFactoryFake;
use Hryvinskyi\CookieConsent\Test\Unit\Fake\PolicyFactoryFake;
use Hryvinskyi\CookieConsent\Test\Unit\Fake\RequestFake;
use Hryvinskyi\CookieConsent\Test\Unit\Fake\StorefrontPolicyFake;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * The request's cookie judged under the current store's policy, with the privacy signal where the store applies it
 */
class VisitorConsentTest extends TestCase
{
    private const NOW = 1794528000;
    private const LIFETIME = 86400;
    private const REVISION = 4;
    private const ID = '3f2b8a5e-9c1d-4e7a-b1f0-2d6c8e4a7b90';
    private const ALL = ['necessary', 'preferences', 'statistics'];

    /**
     * @var ConsentSettingsFake
     */
    private ConsentSettingsFake $settings;

    /**
     * @var RequestFake
     */
    private RequestFake $request;

    /**
     * @var StorefrontPolicyFake
     */
    private StorefrontPolicyFake $policies;

    protected function setUp(): void
    {
        $this->settings = new ConsentSettingsFake(true, ConsentModel::OptIn, self::LIFETIME, true);
        $this->request = new RequestFake(1, null, false, self::NOW);
        $this->policies = new StorefrontPolicyFake($this->policy(ConsentModel::OptIn));
    }

    public function testAValidCookieIsADecidedConsentWithItsCodes(): void
    {
        $this->request->cookie = $this->cookie(self::NOW - 100, ['necessary', 'statistics']);

        $consent = $this->visitor()->current();

        self::assertTrue($consent->isDecided());
        self::assertSame(['necessary', 'statistics'], $consent->getAllowedCodes());
        self::assertSame(self::ID, $consent->getId());
        self::assertSame(DecisionMethod::Custom, $consent->getMethod());
        self::assertSame(self::NOW - 100, $consent->getDecidedAt());
        self::assertSame([1], $this->policies->asked);
    }

    public function testAGarbageCookieIsUndecided(): void
    {
        $this->request->cookie = 'not-a-consent';

        $consent = $this->visitor()->current();

        self::assertFalse($consent->isDecided());
        self::assertSame(['necessary'], $consent->getAllowedCodes());
    }

    public function testAnExpiredConsentIsUndecided(): void
    {
        $this->request->cookie = $this->cookie(self::NOW - self::LIFETIME, ['necessary', 'statistics']);

        $consent = $this->visitor()->current();

        self::assertFalse($consent->isDecided());
        self::assertSame(['necessary'], $consent->getAllowedCodes());
    }

    /**
     * @param list<string> $allowed
     */
    #[DataProvider('signals')]
    public function testThePrivacySignalCountsOnlyWhereTheStoreAppliesIt(
        bool $applied,
        bool $raised,
        array $allowed
    ): void {
        $this->policies->policy = $this->policy(ConsentModel::OptOut);
        $this->settings->privacySignal = $applied;
        $this->request->signal = $raised;

        $consent = $this->visitor()->current();

        self::assertFalse($consent->isDecided());
        self::assertSame($allowed, $consent->getAllowedCodes());
    }

    /**
     * @return array<string, array{0: bool, 1: bool, 2: list<string>}>
     */
    public static function signals(): array
    {
        return [
            'applied and raised' => [true, true, ['necessary']],
            'applied, not raised' => [true, false, self::ALL],
            'raised, not applied' => [false, true, self::ALL],
            'neither' => [false, false, self::ALL],
        ];
    }

    public function testWithTheModuleOffEveryCodeIsAllowedWhateverTheCookieSays(): void
    {
        $this->settings->enabled = false;
        $this->request->signal = true;
        $this->request->cookie = $this->cookie(self::NOW - 100, ['necessary'], DecisionMethod::RejectAll);

        $consent = $this->visitor()->current();

        self::assertFalse($consent->isDecided());
        self::assertSame(self::ALL, $consent->getAllowedCodes());
        self::assertSame(0, $this->request->cookieReads);
    }

    public function testTheSecondQuestionReadsNothingAgain(): void
    {
        $this->request->cookie = $this->cookie(self::NOW - 100, ['necessary']);
        $visitor = $this->visitor();

        $first = $visitor->current();
        $reads = [
            $this->request->cookieReads,
            $this->request->clockReads,
            $this->request->signalReads,
            $this->settings->reads,
            count($this->policies->asked),
        ];
        $second = $visitor->current();

        self::assertSame($first, $second);
        self::assertSame(
            $reads,
            [
                $this->request->cookieReads,
                $this->request->clockReads,
                $this->request->signalReads,
                $this->settings->reads,
                count($this->policies->asked),
            ]
        );
    }

    public function testAForgottenOrResetConsentIsJudgedAgain(): void
    {
        $visitor = $this->visitor();
        $visitor->current();

        $visitor->forget();
        $visitor->current();
        $visitor->_resetState();
        $visitor->current();

        self::assertSame(3, $this->request->cookieReads);
    }

    public function testAnotherStoreIsJudgedUnderItsOwnPolicy(): void
    {
        $visitor = $this->visitor();
        $visitor->current();

        $this->request->storeId = 2;
        $visitor->current();

        self::assertSame([1, 2], $this->policies->asked);
    }

    /**
     * @param list<string> $codes
     */
    private function cookie(int $decidedAt, array $codes, DecisionMethod $method = DecisionMethod::Custom): string
    {
        $states = new ConsentStateFactoryFake();

        return (new ConsentCookieCodec($states))->encode(
            $states->decided(self::ID, self::REVISION, $decidedAt, $method, $codes)
        );
    }

    private function policy(ConsentModel $model): PolicyInterface
    {
        $categories = new PolicyCategoryFactoryFake();

        return (new PolicyFactoryFake())->create(
            $model,
            self::REVISION,
            self::LIFETIME,
            [
                $categories->create('necessary', true, 'Necessary', ''),
                $categories->create('preferences', false, 'Preferences', ''),
                $categories->create('statistics', false, 'Statistics', ''),
            ]
        );
    }

    private function visitor(): VisitorConsent
    {
        $states = new ConsentStateFactoryFake();
        $consents = new ConsentFactoryFake();

        return new VisitorConsent(
            $this->request,
            new ConsentActivityFake($this->settings),
            $this->settings,
            $this->policies,
            $this->request,
            new ConsentCookieCodec($states),
            new ConsentJudge($consents),
            $this->request,
            $this->request,
            $consents
        );
    }
}
