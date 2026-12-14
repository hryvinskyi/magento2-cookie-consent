<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Unit\Model\Check;

use Hryvinskyi\CookieConsent\Model\Check\AddressParts;
use Hryvinskyi\CookieConsent\Api\Data\ConsentModel;
use Hryvinskyi\CookieConsent\Api\Data\RuleTarget;
use Hryvinskyi\CookieConsent\Api\Data\StorageKind;
use Hryvinskyi\CookieConsent\Model\Check\CheckClassifier;
use Hryvinskyi\CookieConsent\Model\Check\CheckLoop;
use Hryvinskyi\CookieConsent\Model\Check\CheckPlan;
use Hryvinskyi\CookieConsent\Model\Check\CheckRun;
use Hryvinskyi\CookieConsent\Model\Check\CheckStatusView;
use Hryvinskyi\CookieConsent\Model\Check\CheckToken;
use Hryvinskyi\CookieConsent\Model\Check\OptionalNames;
use Hryvinskyi\CookieConsent\Model\Check\RandomBytes;
use Hryvinskyi\CookieConsent\Model\Check\ReportCheck;
use Hryvinskyi\CookieConsent\Model\Check\ReportReader;
use Hryvinskyi\CookieConsent\Model\Check\Stage\AcceptStage;
use Hryvinskyi\CookieConsent\Model\Check\Stage\AfterRejectStage;
use Hryvinskyi\CookieConsent\Model\Check\Stage\BeforeStage;
use Hryvinskyi\CookieConsent\Model\Check\Stage\ClearedStage;
use Hryvinskyi\CookieConsent\Model\Check\Stage\GpcStage;
use Hryvinskyi\CookieConsent\Model\Check\Stage\InventoryStage;
use Hryvinskyi\CookieConsent\Model\Check\Stage\RejectStage;
use Hryvinskyi\CookieConsent\Model\Check\Stage\StartStage;
use Hryvinskyi\CookieConsent\Model\Check\UncoveredHosts;
use Hryvinskyi\CookieConsent\Model\Check\Verdict\AcceptVerdict;
use Hryvinskyi\CookieConsent\Model\Check\Verdict\BannerVerdict;
use Hryvinskyi\CookieConsent\Model\Check\Verdict\BeforeVerdict;
use Hryvinskyi\CookieConsent\Model\Check\Verdict\CheckResults;
use Hryvinskyi\CookieConsent\Model\Check\Verdict\CheckVerdicts;
use Hryvinskyi\CookieConsent\Model\Check\Verdict\GpcVerdict;
use Hryvinskyi\CookieConsent\Model\Check\Verdict\RecordVerdict;
use Hryvinskyi\CookieConsent\Model\Check\Verdict\RejectVerdict;
use Hryvinskyi\CookieConsent\Model\Gate\SkipPathMatcher;
use Hryvinskyi\CookieConsent\Test\Unit\Fake\BlockingRuleDataFactoryFake;
use Hryvinskyi\CookieConsent\Test\Unit\Fake\PolicyCategoryFactoryFake;
use Hryvinskyi\CookieConsent\Test\Unit\Fake\PolicyFactoryFake;
use Hryvinskyi\CookieConsent\Test\Unit\Fake\RulePatternFactoryFake;
use Hryvinskyi\CookieConsent\Test\Unit\Fake\StorefrontPolicyFake;
use Hryvinskyi\CookieConsent\Test\Unit\Model\Check\Fake\CheckRunStoreFake;
use Hryvinskyi\CookieConsent\Test\Unit\Model\Check\Fake\ClockFake;
use Hryvinskyi\CookieConsent\Test\Unit\Model\Check\Fake\FingerprintFake;
use Hryvinskyi\CookieConsent\Test\Unit\Model\Check\Fake\GateFake;
use Hryvinskyi\CookieConsent\Test\Unit\Model\Check\Fake\StorefrontFake;
use Hryvinskyi\CookieConsent\Test\Unit\Model\Guard\Fake\DeclaredMatcherFake;
use Hryvinskyi\CookieConsent\Test\Unit\Model\Html\Fake\StoreRuleSetFake;
use Hryvinskyi\CookieConsent\Test\Unit\Model\Record\Detail\Fake\RecordRepositoryFake;
use Hryvinskyi\CookieConsent\Test\Unit\Model\Tracker\Fake\ConsentCookieNamesFake;
use Magento\Framework\Serialize\Serializer\Json;

/**
 * The storefront check's objects as the container wires them, over fakes of everything outside the check
 *
 * The store has the categories `necessary` (essential), `statistics` and `marketing`, revision 3. The declared
 * trackers are `_stat_id` (statistics), `form_key` (necessary) and `tags_seen` in local storage (marketing). Blocking
 * rules hold back `tags.example.net` scripts and `video.example.org` frames.
 */
class CheckKit
{
    public const STORE_ID = 1;
    public const REVISION = 3;
    public const COOKIE = 'hryvinskyi_cookie_consent';

    /** @var CheckRunStoreFake */
    public CheckRunStoreFake $runs;
    /** @var ClockFake */
    public ClockFake $clock;
    /** @var StorefrontFake */
    public StorefrontFake $storefront;
    /** @var GateFake */
    public GateFake $gate;
    /** @var FingerprintFake */
    public FingerprintFake $fingerprint;
    /** @var RecordRepositoryFake */
    public RecordRepositoryFake $records;
    /** @var StorefrontPolicyFake */
    public StorefrontPolicyFake $policies;
    /** @var CheckClassifier */
    public CheckClassifier $classifier;
    /** @var CheckPlan */
    public CheckPlan $plan;
    /** @var CheckVerdicts */
    public CheckVerdicts $verdicts;
    /** @var CheckLoop */
    public CheckLoop $loop;
    /** @var CheckToken */
    public CheckToken $token;
    /** @var ReportReader */
    public ReportReader $reader;

    /**
     * @param bool $rulesUnreadable
     * @param list<string> $grantedBeforeDecision the categories the store's policy grants before a decision
     */
    public function __construct(bool $rulesUnreadable = false, array $grantedBeforeDecision = [])
    {
        $this->runs = new CheckRunStoreFake();
        $this->clock = new ClockFake();
        $this->storefront = new StorefrontFake();
        $this->gate = new GateFake();
        $this->fingerprint = new FingerprintFake();
        $this->records = new RecordRepositoryFake();
        $categories = new PolicyCategoryFactoryFake();
        $this->policies = new StorefrontPolicyFake((new PolicyFactoryFake())->create(
            ConsentModel::OptIn,
            self::REVISION,
            31536000,
            [
                $categories->create('necessary', true, 'Necessary', ''),
                $categories->create('statistics', false, 'Statistics', ''),
                $categories->create('marketing', false, 'Marketing', ''),
            ],
            '',
            $grantedBeforeDecision
        ));
        $this->classifier = new CheckClassifier(
            new DeclaredMatcherFake([
                ['_stat_id', StorageKind::Cookie, 'statistics'],
                ['form_key', StorageKind::Cookie, 'necessary'],
                ['tags_seen', StorageKind::LocalStorage, 'marketing'],
            ]),
            $this->policies,
            new ConsentCookieNamesFake(self::COOKIE)
        );
        $optional = new OptionalNames($this->classifier);
        $this->reader = new ReportReader(new AddressParts());
        $this->plan = new CheckPlan($this->storefront, [
            'start' => new StartStage(),
            'inventory' => new InventoryStage(),
            'cleared' => new ClearedStage($optional),
            'before' => new BeforeStage(),
            'reject' => new RejectStage(),
            'after_reject' => new AfterRejectStage(),
            'accept' => new AcceptStage(),
            'gpc' => new GpcStage(),
        ]);
        $patterns = new RulePatternFactoryFake();
        $rules = new BlockingRuleDataFactoryFake();
        $results = new CheckResults();
        $hosts = new UncoveredHosts(
            new StoreRuleSetFake([
                $rules->create($patterns->create(RuleTarget::ScriptSrc, 'tags.example.net'), 'marketing'),
                $rules->create($patterns->create(RuleTarget::EmbedSrc, 'video.example.org'), 'marketing'),
            ], $rulesUnreadable),
            $this->gate,
            $this->gate,
            new SkipPathMatcher(),
            $this->storefront,
            new AddressParts()
        );
        $this->verdicts = new CheckVerdicts([
            'banner' => new BannerVerdict($results),
            'before' => new BeforeVerdict($results, $optional, $this->classifier, $hosts),
            'reject' => new RejectVerdict($results, $optional),
            'accept' => new AcceptVerdict($results),
            'record' => new RecordVerdict($results, $this->records, $this->policies, $this->storefront),
            'gpc' => new GpcVerdict($results),
        ]);
        $this->loop = new CheckLoop($this->plan, $this->reader, $this->verdicts);
        $this->token = new CheckToken(new RandomBytes());
    }

    /**
     * A run of the store, as the start creates it, stored
     *
     * @param list<string> $pages
     * @param string $token
     * @param ConsentModel $model
     * @param bool $signal
     * @return CheckRun
     */
    public function run(
        array $pages = ['/'],
        string $token = '',
        ConsentModel $model = ConsentModel::OptIn,
        bool $signal = true
    ): CheckRun {
        return $this->runs->add(new CheckRun(
            self::STORE_ID,
            9,
            $this->token->hash($token),
            $this->fingerprint->of(self::STORE_ID),
            $model->value,
            $signal,
            $pages,
            $this->clock->now()->getTimestamp()
        ), $this->clock->now()->getTimestamp());
    }

    /**
     * The report use case over the kit
     *
     * @return ReportCheck
     */
    public function reports(): ReportCheck
    {
        return new ReportCheck($this->token, $this->runs, $this->loop, new Json(), $this->clock);
    }

    /**
     * The status presenter over the kit
     *
     * @return CheckStatusView
     */
    public function view(): CheckStatusView
    {
        return new CheckStatusView($this->plan, $this->verdicts, $this->fingerprint);
    }
}
