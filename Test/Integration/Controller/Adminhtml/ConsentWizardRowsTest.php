<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Integration\Controller\Adminhtml;

use Hryvinskyi\AdminSetupWizard\Api\WizardContributionInterface;
use Hryvinskyi\AdminSetupWizard\Model\Config\SettingLocks;
use Hryvinskyi\AdminSetupWizard\Model\Saving\ChangePlanner;
use Hryvinskyi\AdminSetupWizard\Model\Saving\WizardSaver;
use Hryvinskyi\AdminSetupWizard\Model\Session\WizardSession;
use Hryvinskyi\AdminSetupWizard\Model\Setting\ScopedValuesReader;
use Hryvinskyi\AdminSetupWizard\Model\Setting\SettingDescriptors;
use Hryvinskyi\AdminSetupWizard\Model\Setting\WizardState;
use Hryvinskyi\AdminSetupWizard\Model\Wizard\WizardAccess;
use Hryvinskyi\CookieConsent\Api\Data\BlockingRuleDataInterface;
use Hryvinskyi\CookieConsent\Model\Rule\ManagedRows;
use Hryvinskyi\CookieConsent\Model\Rule\RuleCollector;
use Hryvinskyi\CookieConsent\Model\Rule\TagManagementSources;
use Hryvinskyi\CookieConsent\Model\Wizard\ConsentWizardData;
use Hryvinskyi\CookieConsent\Model\Wizard\ContributedRuleSwitch;
use Hryvinskyi\CookieConsent\Model\Wizard\ContributedRuleSwitches;
use Hryvinskyi\CookieConsent\Model\Wizard\RuleSourceCodes;
use Hryvinskyi\CookieConsent\Model\Wizard\Section\RowsSection;
use Hryvinskyi\CookieConsent\Model\Wizard\SettingFlags;
use Hryvinskyi\CookieConsent\Test\Integration\Fixture\AsksAsTheWizard;
use Hryvinskyi\CookieConsent\Test\Integration\Fixture\SampleRuleSource;
use Hryvinskyi\CookieConsent\Test\Integration\Fixture\SampleTagManagement;
use Magento\Framework\App\Config\ReinitableConfigInterface;
use Magento\Framework\App\Request\Http as HttpRequest;
use Magento\TestFramework\Fixture\AppArea;
use Magento\TestFramework\Fixture\AppIsolation;
use Magento\TestFramework\Fixture\Config;
use Magento\TestFramework\Fixture\DbIsolation;
use Magento\TestFramework\TestCase\AbstractBackendController;

/**
 * A contributed rule row of the Blocking step through the real container: a module's row for its source `sample`,
 * registered the way a module's di.xml registers it, appears in the wizard's `rows` data; its switch and category
 * settings, saved through the wizard package's own save, change what the source contributes to the store's rules;
 * with a module registered as loading the source's tags itself, the row is read-only as `managed` with that module's
 * label; with one of its enabled settings off, read-only as `switched_off`
 *
 * The row's settings are four existing settings of the consent configuration, declared as the wizard's only settings
 * while a test runs. Every write is rolled back with the test's transaction, and the configuration is read again.
 */
#[AppArea('adminhtml'), AppIsolation(true), DbIsolation(true)]
class ConsentWizardRowsTest extends AbstractBackendController
{
    use AsksAsTheWizard;

    private const SAVE = 'backend/hryvinskyi_setup_wizard/wizard/save/id/cookie_consent';

    /**
     * Services that hold the wizard's settings, the rule source pool, the row pool or the tag managements
     */
    private const HOLDERS = [
        WizardAccess::class,
        ChangePlanner::class,
        WizardSaver::class,
        WizardState::class,
        WizardSession::class,
        ScopedValuesReader::class,
        SettingLocks::class,
        RuleSourceCodes::class,
        SettingFlags::class,
        ManagedRows::class,
        RowsSection::class,
        ConsentWizardData::class,
    ];

    /**
     * @var string
     */
    protected $resource = 'Hryvinskyi_CookieConsent::setup';

    /**
     * @var string
     */
    protected $uri = self::SAVE;

    /**
     * @var string
     */
    protected $httpMethod = HttpRequest::METHOD_POST;

    /**
     * Declare the row, its source and its settings, and send requests the way the browser does
     *
     * @inheritDoc
     */
    protected function setUp(): void
    {
        parent::setUp();
        $objectManager = $this->testObjectManager();
        $this->dropHolders();
        $flag = static fn (string $path): array => ['path' => $path, 'kind' => 'flag', 'step' => 'blocking'];
        $objectManager->addSharedInstance(
            $objectManager->create(SettingDescriptors::class, ['descriptors' => [
                ContributedRuleSwitches::WIZARD_ID => [
                    'sample_mode' => $flag(SampleRuleSource::SWITCH_PATH),
                    'sample_category' => [
                        'path' => SampleRuleSource::CATEGORY_PATH,
                        'kind' => 'choice',
                        'step' => 'blocking',
                    ],
                    'sample_enabled' => $flag(SampleRuleSource::ENABLED_PATH),
                    'sample_used' => $flag(SampleRuleSource::USED_PATH),
                ],
            ]]),
            SettingDescriptors::class
        );
        $collector = $objectManager->get(RuleCollector::class);
        self::assertInstanceOf(RuleCollector::class, $collector);
        $objectManager->addSharedInstance(
            $objectManager->create(RuleCollector::class, [
                'sources' => $collector->sources()
                    + [SampleRuleSource::CODE => $objectManager->create(SampleRuleSource::class)],
            ]),
            RuleCollector::class
        );
        $objectManager->addSharedInstance(
            $objectManager->create(ContributedRuleSwitches::class, ['rows' => [
                SampleRuleSource::CODE => $objectManager->create(ContributedRuleSwitch::class, [
                    'source' => SampleRuleSource::CODE,
                    'title' => 'Sample tags',
                    'provider' => 'Sample Tags',
                    'kind' => 'script',
                    'addresses' => ['tag' => SampleRuleSource::HOST],
                    'switchSetting' => 'sample_mode',
                    'onValue' => '1',
                    'offValue' => '0',
                    'categorySetting' => 'sample_category',
                    'enabledSettings' => ['master' => 'sample_enabled', 'used' => 'sample_used'],
                    'offNote' => 'Loads on every page and is told the choice.',
                ]),
            ]]),
            ContributedRuleSwitches::class
        );
        $this->askAsTheBrowser(HttpRequest::METHOD_POST, ['changes' => []]);
    }

    /**
     * Put the container's own services back and read the configuration again
     *
     * @inheritDoc
     */
    protected function tearDown(): void
    {
        $objectManager = $this->testObjectManager();
        foreach ([SettingDescriptors::class, RuleCollector::class, ContributedRuleSwitches::class,
            TagManagementSources::class] as $replaced) {
            $objectManager->removeSharedInstance($replaced);
        }
        $this->dropHolders();
        $this->reinitConfig();
        parent::tearDown();
    }

    #[Config(SampleRuleSource::ENABLED_PATH, '1')]
    #[Config(SampleRuleSource::USED_PATH, '1')]
    public function testTheRowIsInTheWizardsDataAndEditable(): void
    {
        $row = $this->row();

        self::assertSame(
            [
                'source' => SampleRuleSource::CODE,
                'title' => 'Sample tags',
                'addresses' => [SampleRuleSource::HOST],
                'switchSetting' => 'sample_mode',
                'onValue' => '1',
                'offValue' => '0',
                'categorySetting' => 'sample_category',
                'switchFallback' => null,
                'categoryFallback' => null,
                'enabled' => ['sample_enabled', 'sample_used'],
                'readOnly' => false,
                'readOnlyReason' => null,
            ],
            array_intersect_key($row, array_flip([
                'source', 'title', 'addresses', 'switchSetting', 'onValue', 'offValue', 'categorySetting',
                'switchFallback', 'categoryFallback', 'enabled', 'readOnly', 'readOnlyReason',
            ]))
        );
    }

    #[Config(SampleRuleSource::ENABLED_PATH, '1')]
    #[Config(SampleRuleSource::USED_PATH, '1')]
    public function testItsTwoSettingsSavedThroughTheWizardChangeWhatTheSourceContributes(): void
    {
        $this->saveSettings(['sample_mode' => false]);

        self::assertNull($this->contributedCategory(), 'switched off, the source holds nothing back');

        $this->saveSettings(['sample_mode' => true, 'sample_category' => 'statistics']);

        self::assertSame('statistics', $this->contributedCategory());
    }

    #[Config(SampleRuleSource::ENABLED_PATH, '1')]
    #[Config(SampleRuleSource::USED_PATH, '1')]
    public function testARowAModuleManagesIsReadOnlyWithThatModulesLabel(): void
    {
        $objectManager = $this->testObjectManager();
        $objectManager->addSharedInstance(
            $objectManager->create(TagManagementSources::class, [
                'sources' => ['sample' => $objectManager->create(SampleTagManagement::class)],
            ]),
            TagManagementSources::class
        );
        $this->dropHolders();

        $row = $this->row();

        self::assertSame(
            [true, RowsSection::READ_ONLY_MANAGED, SampleTagManagement::LABEL],
            [$row['readOnly'] ?? null, $row['readOnlyReason'] ?? null, $row['managedBy'] ?? null]
        );
    }

    #[Config(SampleRuleSource::ENABLED_PATH, '1')]
    #[Config(SampleRuleSource::USED_PATH, '0')]
    public function testARowWithAnEnabledSettingOffIsSwitchedOff(): void
    {
        $row = $this->row();

        self::assertSame(
            [true, RowsSection::READ_ONLY_SWITCHED_OFF],
            [$row['readOnly'] ?? null, $row['readOnlyReason'] ?? null]
        );
    }

    /**
     * The `sample` row of the wizard's `rows` data
     *
     * @return array<mixed>
     */
    private function row(): array
    {
        $data = $this->testObjectManager()->get(ConsentWizardData::class);
        self::assertInstanceOf(WizardContributionInterface::class, $data);
        $row = $this->at($data->getExtensionData(), 'cookie_consent', RowsSection::KEY, SampleRuleSource::CODE);
        self::assertIsArray($row, 'the row is in the wizard\'s data');

        return $row;
    }

    /**
     * Save settings at the default scope through the wizard package's endpoint
     *
     * @param array<string, mixed> $values setting key to value
     * @return void
     */
    private function saveSettings(array $values): void
    {
        $changes = [];
        foreach ($values as $key => $value) {
            $changes[] = ['scope' => 'default', 'key' => $key, 'op' => 'set', 'value' => $value];
        }
        $answer = $this->post(self::SAVE, ['changes' => $changes]);
        self::assertIsArray($answer['results'] ?? null);
        self::assertSame(
            array_fill(0, count($changes), 'saved'),
            array_column($answer['results'], 'status'),
            (string) json_encode($answer['results'])
        );
        $this->reinitConfig();
    }

    /**
     * The category the `sample` source holds its address back until on the default store view; null without a rule
     *
     * @return string|null
     */
    private function contributedCategory(): ?string
    {
        $collector = $this->testObjectManager()->get(RuleCollector::class);
        self::assertInstanceOf(RuleCollector::class, $collector);
        foreach ($collector->collect($this->storeViewId()) as $rule) {
            self::assertInstanceOf(BlockingRuleDataInterface::class, $rule);
            if ($rule->getPattern()->getValue() === SampleRuleSource::ADDRESS) {
                return $rule->getCategoryCode();
            }
        }

        return null;
    }

    /**
     * Drop every service that holds what a test replaces
     *
     * @return void
     */
    private function dropHolders(): void
    {
        foreach (self::HOLDERS as $holder) {
            $this->testObjectManager()->removeSharedInstance($holder);
        }
    }

    /**
     * Read the configuration again
     *
     * @return void
     */
    private function reinitConfig(): void
    {
        $config = $this->testObjectManager()->get(ReinitableConfigInterface::class);
        self::assertInstanceOf(ReinitableConfigInterface::class, $config);
        $config->reinit();
    }
}
