<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Integration\Model\Rule;

use Hryvinskyi\CookieConsent\Api\BlockingRuleFactoryInterface;
use Hryvinskyi\CookieConsent\Api\BlockingRuleRepositoryInterface;
use Hryvinskyi\CookieConsent\Api\CategoryRepositoryInterface;
use Hryvinskyi\CookieConsent\Api\Data\BlockingRuleInterface;
use Hryvinskyi\CookieConsent\Api\Data\RuleOrigin;
use Hryvinskyi\CookieConsent\Api\Data\RuleTarget;
use Hryvinskyi\CookieConsent\Api\Exception\BlockingRuleException;
use Hryvinskyi\CookieConsent\Api\Exception\BlockingRuleReason;
use Hryvinskyi\CookieConsent\Api\Exception\CategoryRuleException;
use Hryvinskyi\CookieConsent\Api\Exception\CategoryRuleReason;
use Hryvinskyi\CookieConsent\Api\Exception\InvalidPatternReason;
use Hryvinskyi\CookieConsent\Api\PolicyChangeInterface;
use Hryvinskyi\CookieConsent\Model\Rule\BlockingRule;
use Hryvinskyi\CookieConsent\Model\Rule\BlockingRuleRepository;
use Hryvinskyi\CookieConsent\Model\ResourceModel\Rule as RuleResource;
use Hryvinskyi\CookieConsent\Test\Integration\Model\Rule\Fixture\PatternBlindPatternRows;
use Magento\Framework\App\ResourceConnection;
use Magento\Framework\Exception\NoSuchEntityException;
use Magento\Framework\ObjectManagerInterface;
use Magento\TestFramework\Fixture\DbIsolation;
use Magento\TestFramework\Helper\Bootstrap;
use PHPUnit\Framework\TestCase;

/**
 * Blocking rules are stored with their addresses, read and deleted through the real container and database, the rules
 * refuse what they must with their reason, and a category a stored rule names is not deleted
 *
 * Every test runs in a transaction that is rolled back; the announcements a test made are flushed afterwards, so the
 * caches they clean are left empty rather than stale.
 */
#[DbIsolation(true)]
class BlockingRuleRepositoryTest extends TestCase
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
        $change = $this->objectManager->get(PolicyChangeInterface::class);
        self::assertInstanceOf(PolicyChangeInterface::class, $change);
        $change->flush();
    }

    public function testARuleOfEachTargetIsSavedAndReadBack(): void
    {
        $script = $this->repository()->save(
            $this->factory()->create(RuleTarget::ScriptSrc, '*.Tracker.EXAMPLE/Pixel/', 'marketing', 'Pixel')
        );
        $inline = $this->repository()->save(
            $this->factory()->create(RuleTarget::ScriptInline, 'pixel("init"', 'marketing', '', false)
        );
        $embed = $this->repository()->save(
            $this->factory()->create(RuleTarget::EmbedSrc, 'www.video.example/embed/', 'preferences', 'Video player')
        );

        self::assertSame(
            [RuleTarget::ScriptSrc, '*.tracker.example/Pixel/', 'marketing', 'Pixel', true],
            $this->fields($this->repository()->getById((int) $script->getId())),
            'The host is lower-cased, the path kept as written.'
        );
        self::assertSame(
            [RuleTarget::ScriptInline, 'pixel("init"', 'marketing', '', false],
            $this->fields($this->repository()->getById((int) $inline->getId()))
        );
        self::assertSame(
            [RuleTarget::EmbedSrc, 'www.video.example/embed/', 'preferences', 'Video player', true],
            $this->fields($this->repository()->getById((int) $embed->getId()))
        );
    }

    public function testTheListHoldsEveryRuleInIdOrder(): void
    {
        $first = $this->repository()->save($this->factory()->create(RuleTarget::ScriptSrc, 'b.example', 'marketing'));
        $second = $this->repository()->save(
            $this->factory()->create(RuleTarget::ScriptSrc, 'a.example', 'statistics', '', false)
        );

        $ids = array_map(
            static fn (BlockingRuleInterface $rule): ?int => $rule->getId(),
            $this->repository()->getList()
        );

        self::assertSame([$first->getId(), $second->getId()], array_slice($ids, -2));
        $sorted = $ids;
        sort($sorted);
        self::assertSame($sorted, $ids);
    }

    public function testAStoredRuleIsChanged(): void
    {
        $saved = $this->repository()->save($this->factory()->create(RuleTarget::ScriptSrc, 'a.example', 'marketing'));

        $this->repository()->save($saved->setPattern('B.Example')->setCategoryCode('statistics')->setActive(false));

        self::assertSame(
            [RuleTarget::ScriptSrc, 'b.example', 'statistics', '', false],
            $this->fields($this->repository()->getById((int) $saved->getId()))
        );
    }

    public function testADuplicatePatternIsRefusedWhateverItsLetterCase(): void
    {
        $this->repository()->save($this->factory()->create(RuleTarget::ScriptInline, 'measure(', 'statistics'));

        $this->assertSaveRefused(
            BlockingRuleReason::PatternTaken,
            $this->factory()->create(RuleTarget::ScriptInline, 'measure(', 'marketing')
        );
        $this->assertSaveRefused(
            BlockingRuleReason::PatternTaken,
            $this->factory()->create(RuleTarget::ScriptInline, 'MEASURE(', 'marketing')
        );
    }

    public function testTheSamePatternUnderAnotherTargetIsAnotherRule(): void
    {
        $this->repository()->save($this->factory()->create(RuleTarget::ScriptSrc, 'media.example', 'marketing'));

        $embed = $this->repository()->save(
            $this->factory()->create(RuleTarget::EmbedSrc, 'media.example', 'preferences')
        );

        self::assertNotNull($embed->getId());
    }

    /**
     * Outside the test's own transaction, so that the save's rollback is a real one; what it stores is deleted after
     */
    #[DbIsolation(false)]
    public function testADuplicateTheCheckMissedIsReportedAsThePatternTakenAndTheRuleIsNotStored(): void
    {
        $holder = $this->repository()->save(
            $this->factory()->create(RuleTarget::ScriptSrc, 'race.example', 'marketing')
        );
        $repository = $this->objectManager->create(
            BlockingRuleRepository::class,
            ['patternRows' => $this->objectManager->create(PatternBlindPatternRows::class)]
        );
        self::assertInstanceOf(BlockingRuleRepository::class, $repository);
        $rules = $this->ruleRows();
        $rule = $this->factory()->create(RuleTarget::ScriptSrc, 'fresh.example', 'statistics', 'Late');
        $rule->setPatterns(['fresh.example', 'race.example']);

        try {
            $repository->save($rule);
            self::fail('The duplicate pattern was stored.');
        } catch (BlockingRuleException $exception) {
            self::assertSame(BlockingRuleReason::PatternTaken, $exception->getReason());
            self::assertSame($rules, $this->ruleRows(), 'The rule row is rolled back with its patterns.');
            self::assertNull($rule->getId());
        } finally {
            $this->repository()->deleteById((int) $holder->getId());
            if ($rule->getId() !== null) {
                $this->repository()->deleteById($rule->getId());
            }
        }
    }

    public function testARuleWithThreeAddressesIsSavedAndReadBackWithEverythingItCarries(): void
    {
        $rule = $this->factory()->create(
            RuleTarget::EmbedSrc,
            'video.example.com/embed',
            'marketing',
            'Example videos',
            true,
            RuleOrigin::Observed
        );
        $rule->setPatterns(['video.example.com/embed', 'WWW.Video-NoCookie.Example.com/embed', 'vid.example.net'])
            ->setPlaceholder(false)
            ->setPlaceholderTitle('Example video')
            ->setProvider('Example Video');

        $saved = $this->repository()->save($rule);
        $read = $this->repository()->getById((int) $saved->getId());

        self::assertSame(
            ['video.example.com/embed', 'www.video-nocookie.example.com/embed', 'vid.example.net'],
            $read->getPatterns(),
            'Every address is stored as normalised, in the order given.'
        );
        self::assertSame('video.example.com/embed', $read->getPattern());
        self::assertSame(
            [false, 'Example video', 'Example Video', RuleOrigin::Observed],
            [$read->hasPlaceholder(), $read->getPlaceholderTitle(), $read->getProvider(), $read->getOrigin()]
        );
        self::assertNotNull($read->getCreatedAt());
        self::assertEqualsWithDelta(time(), (int) $read->getCreatedAt(), 600);
    }

    public function testANewRuleIsMadeByHandWithAPlaceholderUnlessToldOtherwise(): void
    {
        $saved = $this->repository()->save(
            $this->factory()->create(RuleTarget::EmbedSrc, 'maps.example.net', 'preferences', 'Store map')
        );

        self::assertSame(
            [RuleOrigin::Hand, true, '', ''],
            [$saved->getOrigin(), $saved->hasPlaceholder(), $saved->getPlaceholderTitle(), $saved->getProvider()]
        );
    }

    public function testSavingNewAddressesReplacesTheOldOnesAndFreesThem(): void
    {
        $saved = $this->repository()->save(
            $this->factory()->create(RuleTarget::ScriptSrc, 'old.example', 'marketing', 'Moved')
        );

        $this->repository()->save($saved->setPatterns(['new.example', 'cdn.new.example']));
        $other = $this->repository()->save(
            $this->factory()->create(RuleTarget::ScriptSrc, 'old.example', 'marketing')
        );

        self::assertSame(
            ['new.example', 'cdn.new.example'],
            $this->repository()->getById((int) $saved->getId())->getPatterns()
        );
        self::assertSame(['old.example'], $other->getPatterns());
    }

    public function testAnAddressTakenByAnotherRuleIsRefusedNamingThatRule(): void
    {
        $holder = $this->repository()->save(
            $this->factory()->create(RuleTarget::EmbedSrc, 'video.example.com/embed', 'marketing', 'Videos')
        );
        $rule = $this->factory()->create(RuleTarget::EmbedSrc, 'player.example', 'marketing', 'Player');
        $rule->setPatterns(['player.example', 'VIDEO.Example.com/embed']);

        try {
            $this->repository()->save($rule);
            self::fail('The taken address was stored.');
        } catch (BlockingRuleException $exception) {
            self::assertSame(BlockingRuleReason::PatternTaken, $exception->getReason());
            self::assertSame('VIDEO.Example.com/embed', $exception->getPattern());
            self::assertSame($holder->getId(), $exception->getHolderRuleId());
        }
    }

    public function testARuleKeepsItsOwnAddressesWhenItIsSavedAgain(): void
    {
        $saved = $this->repository()->save(
            $this->factory()->create(RuleTarget::ScriptSrc, 'own.example', 'marketing', 'Own')
        );

        $again = $this->repository()->save($saved->setLabel('Renamed'));

        self::assertSame(['Renamed', ['own.example']], [$again->getLabel(), $again->getPatterns()]);
    }

    public function testTheListReadsEveryRulesAddresses(): void
    {
        $first = $this->factory()->create(RuleTarget::ScriptSrc, 'one.example', 'marketing');
        $first->setPatterns(['one.example', 'two.example']);
        $firstId = $this->repository()->save($first)->getId();
        $secondId = $this->repository()->save(
            $this->factory()->create(RuleTarget::EmbedSrc, 'three.example', 'marketing')
        )->getId();

        $patterns = [];
        foreach ($this->repository()->getList() as $rule) {
            $patterns[(int) $rule->getId()] = $rule->getPatterns();
        }

        self::assertSame(['one.example', 'two.example'], $patterns[(int) $firstId]);
        self::assertSame(['three.example'], $patterns[(int) $secondId]);
    }

    public function testADeletedRuleTakesItsAddressesWithIt(): void
    {
        $saved = $this->repository()->save(
            $this->factory()->create(RuleTarget::ScriptSrc, 'gone.example', 'marketing')
        );

        $this->repository()->deleteById((int) $saved->getId());

        self::assertNotNull($this->repository()->save(
            $this->factory()->create(RuleTarget::ScriptSrc, 'gone.example', 'marketing')
        )->getId());
    }

    public function testAnUnknownCategoryIsRefused(): void
    {
        $this->assertSaveRefused(
            BlockingRuleReason::CategoryUnknown,
            $this->factory()->create(RuleTarget::ScriptSrc, 'example.com', 'nobody_has_it')
        );
    }

    public function testARuleIntoTheEssentialCategoryIsAccepted(): void
    {
        $saved = $this->repository()->save(
            $this->factory()->create(RuleTarget::ScriptSrc, 'cdn.example.com', 'necessary', 'Library')
        );

        self::assertSame('necessary', $saved->getCategoryCode());
    }

    public function testAMalformedPatternIsRefusedWithTheGrammarsReason(): void
    {
        try {
            $this->repository()->save($this->factory()->create(RuleTarget::EmbedSrc, 'exa mple.com', 'marketing'));
            self::fail('The malformed pattern was stored.');
        } catch (BlockingRuleException $exception) {
            self::assertSame(BlockingRuleReason::PatternInvalid, $exception->getReason());
            self::assertSame(InvalidPatternReason::Host, $exception->getPatternReason());
        }
    }

    public function testATargetCannotBeChanged(): void
    {
        $saved = $this->repository()->save($this->factory()->create(RuleTarget::ScriptSrc, 'a.example', 'marketing'));
        self::assertInstanceOf(BlockingRule::class, $saved);
        $saved->setData(BlockingRule::TARGET, RuleTarget::EmbedSrc->value);

        $this->assertSaveRefused(BlockingRuleReason::TargetChanged, $saved);
    }

    public function testALabelThatDoesNotFitIsRefused(): void
    {
        $this->assertSaveRefused(
            BlockingRuleReason::LabelInvalid,
            $this->factory()->create(RuleTarget::ScriptSrc, 'example.com', 'marketing', str_repeat('l', 101))
        );
    }

    public function testADeletedRuleIsGone(): void
    {
        $saved = $this->repository()->save($this->factory()->create(RuleTarget::ScriptSrc, 'a.example', 'marketing'));
        $id = (int) $saved->getId();

        $this->repository()->deleteById($id);

        $this->expectException(NoSuchEntityException::class);
        $this->repository()->getById($id);
    }

    public function testDeletingAnUnknownRuleIsNoSuchEntity(): void
    {
        $this->expectException(NoSuchEntityException::class);

        $this->repository()->deleteById(987654321);
    }

    public function testACategoryAStoredRuleNamesCannotBeDeleted(): void
    {
        $categories = $this->objectManager->get(CategoryRepositoryInterface::class);
        self::assertInstanceOf(CategoryRepositoryInterface::class, $categories);
        $this->repository()->save(
            $this->factory()->create(RuleTarget::ScriptSrc, 'ads.example', 'marketing', '', false)
        );

        try {
            $categories->deleteByCode('marketing');
            self::fail('A category a stored rule names was deleted.');
        } catch (CategoryRuleException $exception) {
            self::assertSame(CategoryRuleReason::InUse, $exception->getReason());
        }
        self::assertSame('marketing', $categories->getByCode('marketing')->getCode());
    }

    /**
     * The number of rows of the rule table
     *
     * @return int
     */
    private function ruleRows(): int
    {
        $resource = $this->objectManager->get(ResourceConnection::class);
        self::assertInstanceOf(ResourceConnection::class, $resource);
        $connection = $resource->getConnection();

        return (int) $connection->fetchOne(
            $connection->select()->from($resource->getTableName(RuleResource::TABLE), ['COUNT(*)'])
        );
    }

    /**
     * @param BlockingRuleReason $reason
     * @param BlockingRuleInterface $rule
     * @return void
     */
    private function assertSaveRefused(BlockingRuleReason $reason, BlockingRuleInterface $rule): void
    {
        try {
            $this->repository()->save($rule);
            self::fail('The rule was saved.');
        } catch (BlockingRuleException $exception) {
            self::assertSame($reason, $exception->getReason());
        }
    }

    /**
     * @param BlockingRuleInterface $rule
     * @return array{RuleTarget, string, string, string, bool}
     */
    private function fields(BlockingRuleInterface $rule): array
    {
        return [
            $rule->getTarget(),
            $rule->getPattern(),
            $rule->getCategoryCode(),
            $rule->getLabel(),
            $rule->isActive(),
        ];
    }

    private function repository(): BlockingRuleRepositoryInterface
    {
        $repository = $this->objectManager->get(BlockingRuleRepositoryInterface::class);
        self::assertInstanceOf(BlockingRuleRepositoryInterface::class, $repository);

        return $repository;
    }

    private function factory(): BlockingRuleFactoryInterface
    {
        $factory = $this->objectManager->get(BlockingRuleFactoryInterface::class);
        self::assertInstanceOf(BlockingRuleFactoryInterface::class, $factory);

        return $factory;
    }
}
