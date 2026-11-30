<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Integration\Model\Rule;

use Hryvinskyi\CookieConsent\Api\BlockingRuleSourceInterface;
use Hryvinskyi\CookieConsent\Api\ContributedRulesInterface;
use Hryvinskyi\CookieConsent\Api\Data\BlockingRuleDataInterface;
use Hryvinskyi\CookieConsent\Api\Data\ContributedRuleRowInterface;
use Hryvinskyi\CookieConsent\Model\Rule\ManagedRows;
use Hryvinskyi\CookieConsent\Model\Rule\ManagedRowsInterface;
use Hryvinskyi\CookieConsent\Model\Rule\RuleCollector;
use Hryvinskyi\CookieConsent\Model\Rule\StoredRuleSource;
use Hryvinskyi\CookieConsent\Model\Rule\TagManagementSources;
use Hryvinskyi\CookieConsent\Test\Integration\Model\Rule\Fixture\ContributedRuleSource;
use Hryvinskyi\CookieConsent\Test\Integration\Model\Rule\Fixture\DescribedRuleSource;
use Hryvinskyi\CookieConsent\Test\Integration\Model\Rule\Fixture\TagLoaderSource;
use Magento\Framework\ObjectManagerInterface;
use Magento\Store\Model\StoreManagerInterface;
use Magento\TestFramework\Fixture\AppArea;
use Magento\TestFramework\Helper\Bootstrap;
use Magento\TestFramework\ObjectManager;
use PHPUnit\Framework\TestCase;

/**
 * The contributed sources as the consent admin shows them, through the real container: a source that describes
 * itself in its words, one that does not from its rules, and a row whose tags a registered module loads carrying
 * that module's label and note while the rules a store's rule set is built from stay as they were
 *
 * The tag management pool is configured for one test and emptied again afterwards; nothing is written.
 */
#[AppArea('adminhtml')]
class ContributedRulesTest extends TestCase
{
    /**
     * @var ObjectManagerInterface
     */
    private ObjectManagerInterface $objectManager;

    protected function setUp(): void
    {
        $this->objectManager = Bootstrap::getObjectManager();
    }

    protected function tearDown(): void
    {
        $this->configureManagement([]);
    }

    public function testTheContainerHandsOutTheContributedRules(): void
    {
        self::assertInstanceOf(
            ContributedRulesInterface::class,
            $this->objectManager->get(ContributedRulesInterface::class)
        );
    }

    public function testASourceThatDescribesItselfAndOneThatDoesNotAreEachOneRow(): void
    {
        $managedRows = $this->objectManager->create(ManagedRowsInterface::class);
        self::assertInstanceOf(ManagedRowsInterface::class, $managedRows);
        $rows = $this->contributedRules($managedRows)->describeAll();

        self::assertSame(
            [
                ['described', 'Example tags', 'held_back', 'marketing', 'Held back until marketing is allowed.',
                    [DescribedRuleSource::HOST], 'Example tags wait for marketing.', true, ''],
                ['plain', 'plain', 'held_back', 'statistics', '', ['stats.example.org'], '', true, ''],
            ],
            array_map(
                static fn (ContributedRuleRowInterface $row): array => [
                    $row->getSourceCode(),
                    $row->getLabel(),
                    $row->getStatus()->value,
                    $row->getCategoryCode(),
                    $row->getReason(),
                    $row->getAddresses(),
                    $row->getHowItWorks(),
                    $row->appliesToEveryStoreView(),
                    $row->getManagedBy(),
                ],
                $rows
            )
        );
        self::assertSame($this->storefrontStoreIds(), $rows[0]->getStoreIds());
    }

    public function testARowWhoseTagsARegisteredModuleLoadsCarriesItsLabelAndNoteAndTheRuleSetStaysAsItWas(): void
    {
        $storeId = $this->defaultStoreId();
        $before = $this->summary($this->collector()->collect($storeId));

        $this->configureManagement(['example' => ['instance' => TagLoaderSource::class]]);
        $managedRows = $this->objectManager->create(ManagedRows::class, [
            'sources' => $this->objectManager->create(TagManagementSources::class),
        ]);
        self::assertInstanceOf(ManagedRows::class, $managedRows);
        $rows = $this->contributedRules($managedRows)->describeAll();

        self::assertSame(
            [
                ['described', TagLoaderSource::LABEL, TagLoaderSource::NOTE],
                ['plain', '', ''],
            ],
            array_map(
                static fn (ContributedRuleRowInterface $row): array => [
                    $row->getSourceCode(),
                    $row->getManagedBy(),
                    $row->getManagedNote(),
                ],
                $rows
            )
        );
        self::assertSame($before, $this->summary($this->collector()->collect($storeId)));
    }

    /**
     * The contributed rules of a pool holding the stored rules and the two test sources
     *
     * @param ManagedRowsInterface $managedRows
     * @return ContributedRulesInterface
     */
    private function contributedRules(ManagedRowsInterface $managedRows): ContributedRulesInterface
    {
        $contributed = $this->objectManager->create(ContributedRulesInterface::class, [
            'collector' => $this->collector(),
            'managedRows' => $managedRows,
        ]);
        self::assertInstanceOf(ContributedRulesInterface::class, $contributed);

        return $contributed;
    }

    private function collector(): RuleCollector
    {
        $collector = $this->objectManager->create(RuleCollector::class, [
            'sources' => [
                'stored' => $this->objectManager->get(StoredRuleSource::class),
                'described' => $this->source(DescribedRuleSource::class, []),
                'plain' => $this->source(ContributedRuleSource::class, [
                    'code' => 'plain',
                    'rules' => [['script_src', 'stats.example.org', 'statistics', 'Stats']],
                ]),
            ],
        ]);
        self::assertInstanceOf(RuleCollector::class, $collector);

        return $collector;
    }

    /**
     * @param class-string<BlockingRuleSourceInterface> $class
     * @param array<string, mixed> $arguments
     * @return BlockingRuleSourceInterface
     */
    private function source(string $class, array $arguments): BlockingRuleSourceInterface
    {
        $source = $this->objectManager->create($class, $arguments);
        self::assertInstanceOf(BlockingRuleSourceInterface::class, $source);

        return $source;
    }

    /**
     * Set the tag management pool through the object manager's configuration
     *
     * @param array<string, array{instance: class-string}> $sources
     * @return void
     */
    private function configureManagement(array $sources): void
    {
        self::assertInstanceOf(ObjectManager::class, $this->objectManager);
        $this->objectManager->configure([
            TagManagementSources::class => ['arguments' => ['sources' => $sources]],
        ]);
    }

    /**
     * @param list<BlockingRuleDataInterface> $rules
     * @return list<array{string, string, string, string, int|null}>
     */
    private function summary(array $rules): array
    {
        return array_map(
            static fn (BlockingRuleDataInterface $rule): array => [
                $rule->getPattern()->getTarget()->value,
                $rule->getPattern()->getValue(),
                $rule->getCategoryCode(),
                $rule->getLabel(),
                $rule->getRuleId(),
            ],
            $rules
        );
    }

    /**
     * @return list<int>
     */
    private function storefrontStoreIds(): array
    {
        $ids = [];
        foreach ($this->storeManager()->getStores() as $store) {
            $ids[] = (int) $store->getId();
        }
        sort($ids);

        return $ids;
    }

    private function defaultStoreId(): int
    {
        return (int) $this->storeManager()->getDefaultStoreView()?->getId();
    }

    private function storeManager(): StoreManagerInterface
    {
        $storeManager = $this->objectManager->get(StoreManagerInterface::class);
        self::assertInstanceOf(StoreManagerInterface::class, $storeManager);

        return $storeManager;
    }
}
