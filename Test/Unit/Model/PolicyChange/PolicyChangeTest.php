<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Unit\Model\PolicyChange;

use Hryvinskyi\CookieConsent\Model\PolicyChange\PolicyChange;
use Hryvinskyi\CookieConsent\Test\Unit\Fake\LoggerFake;
use Hryvinskyi\CookieConsent\Test\Unit\Fake\PolicyChangeStepFake;
use Hryvinskyi\CookieConsent\Test\Unit\Fake\StepJournal;
use Hryvinskyi\CookieConsent\Test\Unit\Fake\StorefrontStoresFake;
use PHPUnit\Framework\TestCase;
use Psr\Log\LogLevel;

/**
 * Announcements only record; one flush hands their union to each step once, in order, and forgets them
 */
class PolicyChangeTest extends TestCase
{
    /**
     * @var StepJournal
     */
    private StepJournal $journal;

    /**
     * @var LoggerFake
     */
    private LoggerFake $logger;

    protected function setUp(): void
    {
        $this->journal = new StepJournal();
        $this->logger = new LoggerFake();
    }

    public function testSeveralAnnouncementsAndOneFlushRunEachStepOnceWithTheirUnion(): void
    {
        $change = $this->change(['first' => false, 'second' => false]);

        $change->announce([3, 1]);
        $change->announce([1]);
        $change->announce([2]);
        self::assertSame([], $this->journal->calls, 'An announcement cleans nothing yet.');
        $change->flush();

        self::assertSame([['first', [1, 2, 3]], ['second', [1, 2, 3]]], $this->journal->calls);
    }

    public function testEveryStoreAbsorbsAnyListAndMeansEveryStorefrontStore(): void
    {
        $change = $this->change(['clean' => false]);

        $change->announce([5]);
        $change->announce();
        $change->announce([2]);
        $change->flush();

        self::assertSame([['clean', [1, 2, 7]]], $this->journal->calls);
    }

    public function testAFlushWithNothingAnnouncedCallsNoStep(): void
    {
        $this->change(['clean' => false])->flush();

        self::assertSame([], $this->journal->calls);
    }

    public function testAThrowingStepIsLoggedAsCriticalAndTheNextStillRuns(): void
    {
        $change = $this->change(['failing' => true, 'next' => false]);

        $change->announce([1]);
        $change->flush();

        self::assertSame([['failing', [1]], ['next', [1]]], $this->journal->calls);
        self::assertCount(1, $this->logger->records);
        self::assertSame(LogLevel::CRITICAL, $this->logger->records[0]['level']);
        self::assertStringContainsString('failing', $this->logger->records[0]['message']);
        self::assertInstanceOf(\RuntimeException::class, $this->logger->records[0]['context']['exception']);
    }

    public function testASecondFlushDoesNothing(): void
    {
        $change = $this->change(['clean' => false]);

        $change->announce([1]);
        $change->flush();
        $change->flush();

        self::assertSame([['clean', [1]]], $this->journal->calls);
    }

    public function testWhatIsAnnouncedAfterAFlushWaitsForTheNextOne(): void
    {
        $change = $this->change(['clean' => false]);

        $change->announce();
        $change->flush();
        $change->announce([7]);
        $change->flush();

        self::assertSame([['clean', [1, 2, 7]], ['clean', [7]]], $this->journal->calls);
    }

    /**
     * @param array<string, bool> $steps each step's name to whether it throws
     */
    private function change(array $steps): PolicyChange
    {
        $built = [];
        foreach ($steps as $name => $fails) {
            $built[$name] = new PolicyChangeStepFake($this->journal, $name, $fails);
        }

        return new PolicyChange(new StorefrontStoresFake([1, 2, 7]), $this->logger, $built);
    }
}
