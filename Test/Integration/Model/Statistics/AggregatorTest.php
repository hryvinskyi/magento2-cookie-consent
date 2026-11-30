<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Integration\Model\Statistics;

use Hryvinskyi\CookieConsent\Model\ResourceModel\StatRecordFeed;
use Hryvinskyi\CookieConsent\Model\ResourceModel\StatTables;
use Hryvinskyi\CookieConsent\Model\ResourceModel\StatWatermark;
use Hryvinskyi\CookieConsent\Model\Statistics\Aggregator;
use Hryvinskyi\CookieConsent\Model\Statistics\AggregatorInterface;
use Hryvinskyi\CookieConsent\Model\Statistics\WatermarkInterface;
use Hryvinskyi\CookieConsent\Test\Integration\Model\Statistics\Fixture\FixedClock;
use Hryvinskyi\CookieConsent\Test\Integration\Model\Statistics\Fixture\FreeLock;
use Hryvinskyi\CookieConsent\Test\Integration\Model\Statistics\Fixture\StatisticsTables;
use Hryvinskyi\CookieConsent\Test\Integration\Model\Statistics\Fixture\WatermarkProbe;
use Magento\Framework\App\ResourceConnection;
use Magento\Framework\ObjectManagerInterface;
use Magento\TestFramework\Fixture\DbIsolation;
use Magento\TestFramework\Helper\Bootstrap;
use PHPUnit\Framework\TestCase;
use Psr\Clock\ClockInterface;

/**
 * The aggregator counts committed records into both statistics tables exactly once, through the real container
 * and database
 *
 * The counting step commits, and a counting step that fails must really roll back, which a test inside the
 * framework's own transaction cannot show. So the test runs without the framework's isolation: it saves the
 * watermark table's rows before it changes anything, moves the watermark past every record that was there before it
 * began, and writes its records under store ids no store uses. Whatever the outcome — a failed assertion, an
 * exception, a failure in its own setup — the cleanup rolls back an open transaction, deletes the test's records
 * and statistics rows, and puts the watermark rows back exactly as they were; each step runs even when the one
 * before it fails.
 */
#[DbIsolation(false)]
class AggregatorTest extends TestCase
{
    private const STORE = 64001;
    private const OTHER_STORE = 64002;

    /** 2001-02-03 23:59:30 UTC: thirty seconds before a UTC day ends */
    private const LATE = 981244770;

    /** How long the first run waits for the second to show up waiting on the watermark, in tenths of a second */
    private const WAIT_STEPS = 100;
    private const WAIT_STEP_MICROSECONDS = 100000;

    /** How long the first run waits for the second to answer, in seconds */
    private const ANSWER_TIMEOUT = 60;

    /**
     * @var ObjectManagerInterface
     */
    private ObjectManagerInterface $objectManager;

    /**
     * @var StatisticsTables
     */
    private StatisticsTables $tables;

    /**
     * The watermark table's rows as they were before the test; null until they were saved
     *
     * @var list<array<string, mixed>>|null
     */
    private ?array $watermarkBefore = null;

    /**
     * @var list<int>
     */
    private array $recordIds = [];

    protected function setUp(): void
    {
        $this->objectManager = Bootstrap::getObjectManager();
        $tables = $this->objectManager->get(StatisticsTables::class);
        self::assertInstanceOf(StatisticsTables::class, $tables);
        $this->tables = $tables;

        self::assertSame([], $this->tables->decisions(self::STORE), 'The test store must start without statistics.');
        self::assertSame([], $this->tables->decisions(self::OTHER_STORE));
        self::assertSame([], $this->tables->grants(self::STORE));
        self::assertSame([], $this->tables->grants(self::OTHER_STORE));
        $this->watermarkBefore = $this->tables->watermarkRows();
        $this->tables->setWatermark($this->tables->maxRecordId());
    }

    /**
     * Undo everything the test changed, whatever happened; nothing is undone when the setup changed nothing yet
     *
     * @return void
     */
    protected function tearDown(): void
    {
        if ($this->watermarkBefore === null) {
            return;
        }
        $connection = $this->tables->connection();
        try {
            while ($connection->getTransactionLevel() > 0) {
                $connection->rollBack();
            }
        } finally {
            try {
                $this->tables->deleteRecords($this->recordIds);
            } finally {
                try {
                    $this->tables->deleteStats([self::STORE, self::OTHER_STORE]);
                } finally {
                    $this->tables->restoreWatermark($this->watermarkBefore);
                }
            }
        }
    }

    public function testTheContainerBuildsTheAggregatorOnTheModulesPorts(): void
    {
        self::assertInstanceOf(Aggregator::class, $this->objectManager->get(AggregatorInterface::class));
        self::assertInstanceOf(StatWatermark::class, $this->objectManager->get(WatermarkInterface::class));
        self::assertInstanceOf(ClockInterface::class, $this->objectManager->get(ClockInterface::class));
    }

    public function testRecordsAreCountedIntoBothTablesAndASecondRunAddsNothing(): void
    {
        $this->record(self::STORE, self::LATE, 'accept_all', 'necessary-preferences-statistics-marketing');
        $this->record(self::STORE, self::LATE + 10, 'reject_all', 'necessary');
        $this->record(self::STORE, self::LATE + 40, 'custom', 'necessary-statistics');
        $last = $this->record(self::OTHER_STORE, self::LATE + 50, 'accept_all', 'necessary-marketing');
        $aggregator = $this->aggregator(time());

        self::assertSame(4, $aggregator->aggregate());
        self::assertSame(0, $aggregator->aggregate(), 'A second run adds nothing.');

        self::assertSame(
            ['2001-02-03|accept_all' => 1, '2001-02-03|reject_all' => 1, '2001-02-04|custom' => 1],
            $this->tables->decisions(self::STORE)
        );
        self::assertSame(['2001-02-04|accept_all' => 1], $this->tables->decisions(self::OTHER_STORE));
        self::assertSame(
            [
                '2001-02-03|marketing' => 1,
                '2001-02-03|necessary' => 2,
                '2001-02-03|preferences' => 1,
                '2001-02-03|statistics' => 1,
                '2001-02-04|necessary' => 1,
                '2001-02-04|statistics' => 1,
            ],
            $this->tables->grants(self::STORE)
        );
        self::assertSame(
            ['2001-02-04|marketing' => 1, '2001-02-04|necessary' => 1],
            $this->tables->grants(self::OTHER_STORE)
        );
        self::assertSame($last, $this->tables->watermark());
    }

    /**
     * The run's clock lies before every record, so the new watermark at 0 counts nothing that is not the test's
     *
     * @return void
     */
    public function testTheFirstRunCreatesTheWatermarkRowWhenThereIsNone(): void
    {
        $this->tables->restoreWatermark([]);
        self::assertNull($this->tables->watermark());

        self::assertSame(0, $this->aggregator(0)->aggregate());

        self::assertSame(0, $this->tables->watermark());
        self::assertCount(1, $this->tables->watermarkRows());
    }

    public function testATestRecordIsNotCountedAndTheWatermarkMovesPastIt(): void
    {
        $this->record(self::STORE, self::LATE, 'accept_all', 'necessary-statistics');
        $test = $this->record(self::STORE, self::LATE + 10, 'reject_all', 'necessary', true);

        $this->aggregator(time())->aggregate();

        self::assertSame(['2001-02-03|accept_all' => 1], $this->tables->decisions(self::STORE));
        self::assertSame(
            ['2001-02-03|necessary' => 1, '2001-02-03|statistics' => 1],
            $this->tables->grants(self::STORE)
        );
        self::assertSame($test, $this->tables->watermark(), 'The watermark moves past the test record.');
    }

    public function testDeletingACountedRecordChangesNoNumber(): void
    {
        $id = $this->record(self::STORE, self::LATE, 'gpc', 'necessary');
        $this->aggregator(time())->aggregate();

        $this->tables->deleteRecords([$id]);
        $this->aggregator(time())->aggregate();

        self::assertSame(['2001-02-03|gpc' => 1], $this->tables->decisions(self::STORE));
    }

    public function testARecordFromTheLastSixtySecondsWaitsAndIsCountedOnceWhenItIsOlder(): void
    {
        $now = time();
        $this->record(self::STORE, $now - 30, 'accept_all', 'necessary');

        self::assertSame(0, $this->aggregator($now)->aggregate());
        self::assertSame([], $this->tables->decisions(self::STORE));

        self::assertSame(1, $this->aggregator($now + 31)->aggregate());
        self::assertSame(0, $this->aggregator($now + 600)->aggregate());
        self::assertSame([gmdate('Y-m-d', $now - 30) . '|accept_all' => 1], $this->tables->decisions(self::STORE));
    }

    public function testARunThatFailsAfterWritingItsIncrementsLeavesTheNumbersAndTheWatermarkAsTheyWere(): void
    {
        $this->record(self::STORE, self::LATE, 'accept_all', 'necessary');
        $last = $this->record(self::STORE, self::LATE + 1, 'reject_all', 'necessary');
        $before = $this->tables->watermark();
        $probe = $this->probe();
        $probe->afterMove = static function (): void {
            throw new \RuntimeException('The counting run died after writing.');
        };

        try {
            $this->aggregator(time(), $probe)->aggregate();
            self::fail('The failure was swallowed.');
        } catch (\RuntimeException $exception) {
            self::assertSame('The counting run died after writing.', $exception->getMessage());
        }

        self::assertSame([], $this->tables->decisions(self::STORE));
        self::assertSame([], $this->tables->grants(self::STORE));
        self::assertSame($before, $this->tables->watermark());

        self::assertSame(2, $this->aggregator(time())->aggregate());
        self::assertSame(
            ['2001-02-03|accept_all' => 1, '2001-02-03|reject_all' => 1],
            $this->tables->decisions(self::STORE)
        );
        self::assertSame($last, $this->tables->watermark());
    }

    /**
     * Two runs started together count each record once, by the database alone
     *
     * Both runs are given a run lock every run gets, as a lock backend that lets two runs past it would, so only the
     * watermark's row lock stands between them. The first run is held inside its counting transaction, right after
     * it wrote its increments and moved the watermark. While it is held there, a second process — a fork with a
     * database connection of its own, as a second cron server would have — starts a complete aggregator. The test
     * watches the server until the second run's claim of the watermark shows up waiting, then lets the first run
     * commit. The second run must then find the watermark moved and count nothing; it reports over a socket pair.
     * An aggregator that read the watermark without claiming it would instead count the same records and wait on
     * the first run's statistics rows, which the test sees as no claim waiting and as a second count.
     *
     * The fork must not touch the connection it inherited, so it builds its own, and it ends with SIGKILL in every
     * path: no destructor or shutdown function of the forked test runner may close a connection the first process
     * uses, and it may never run on into the rest of the suite. The first process kills and reaps it in every path.
     */
    public function testTwoAggregatorsStartedTogetherCountEachRecordOnce(): void
    {
        self::assertTrue(
            function_exists('pcntl_fork') && function_exists('posix_kill'),
            'The second run needs a second process: the pcntl and posix extensions of the command line.'
        );
        $this->record(self::STORE, self::LATE, 'accept_all', 'necessary-statistics');
        $this->record(self::STORE, self::LATE + 1, 'custom', 'necessary');
        $last = $this->record(self::OTHER_STORE, self::LATE + 2, 'reject_all', 'necessary');

        $second = null;
        $waited = false;
        $probe = $this->probe();
        $probe->afterMove = function () use (&$second, &$waited, $probe): void {
            $probe->afterMove = null;
            $second = $this->startSecondAggregator();
            $waited = $this->waitForTheSecondClaim();
        };

        try {
            $counted = $this->aggregator(time(), $probe, new FreeLock())->aggregate();
        } finally {
            $answer = $second === null ? null : $this->collect($second);
        }

        self::assertNotNull($second, 'The second run was never started.');
        self::assertTrue($waited, 'The second run did not wait on the watermark the first run held.');
        self::assertIsArray($answer, 'The second run answered nothing.');
        $error = $answer['error'] ?? null;
        self::assertNull($error, is_string($error) ? $error : '');
        self::assertSame(0, $answer['counted'] ?? null, 'The second run counted what the first run counted.');
        self::assertSame(3, $counted);
        self::assertSame(
            ['2001-02-03|accept_all' => 1, '2001-02-03|custom' => 1],
            $this->tables->decisions(self::STORE)
        );
        self::assertSame(['2001-02-03|reject_all' => 1], $this->tables->decisions(self::OTHER_STORE));
        self::assertSame(
            ['2001-02-03|necessary' => 2, '2001-02-03|statistics' => 1],
            $this->tables->grants(self::STORE)
        );
        self::assertSame($last, $this->tables->watermark());
    }

    /**
     * Fork; the child runs a whole aggregator on a connection of its own and reports
     *
     * @return array{pid: int, reader: resource}
     */
    private function startSecondAggregator(): array
    {
        $sockets = stream_socket_pair(STREAM_PF_UNIX, STREAM_SOCK_STREAM, STREAM_IPPROTO_IP);
        self::assertIsArray($sockets);
        [$reader, $writer] = $sockets;
        $pid = pcntl_fork();
        self::assertNotSame(-1, $pid, 'The second process could not be started.');
        if ($pid === 0) {
            try {
                fclose($reader);
                $this->aggregateAsSecondProcess($writer);
            } finally {
                posix_kill(posix_getpid(), SIGKILL);
            }
        }
        fclose($writer);

        return ['pid' => $pid, 'reader' => $reader];
    }

    /**
     * Read what the child reported, then kill and reap it, in every path
     *
     * @param array{pid: int, reader: resource} $second
     * @return array<mixed>|null
     */
    private function collect(array $second): ?array
    {
        try {
            stream_set_timeout($second['reader'], self::ANSWER_TIMEOUT);
            $answer = stream_get_contents($second['reader']);
            fclose($second['reader']);
        } finally {
            posix_kill($second['pid'], SIGKILL);
            pcntl_waitpid($second['pid'], $status);
        }
        $decoded = json_decode((string) $answer, true);

        return is_array($decoded) ? $decoded : null;
    }

    /**
     * Wait until the server shows the second run's claim of the watermark, which runs while it waits on the row lock
     *
     * Another connection's statement is visible in the process list to the same database user.
     *
     * @return bool whether it was seen
     */
    private function waitForTheSecondClaim(): bool
    {
        $connection = $this->tables->connection();
        $select = $connection->select()
            ->from('information_schema.PROCESSLIST', ['ID'])
            ->where('ID <> CONNECTION_ID()')
            ->where('INFO LIKE ?', '%INSERT INTO%' . $this->tables->watermarkTable() . '%');
        for ($step = 0; $step < self::WAIT_STEPS; ++$step) {
            if ($connection->fetchCol($select) !== []) {
                return true;
            }
            usleep(self::WAIT_STEP_MICROSECONDS);
        }

        return false;
    }

    /**
     * In the forked process: count through an aggregator built on a connection of its own, report, and die
     *
     * The process kills itself in every path, also when reporting fails, so it never runs on into the rest of the
     * suite. Its lock wait outlasts the first run's wait for it, so it waits for the first run's commit.
     *
     * @param resource $writer
     * @return void
     */
    private function aggregateAsSecondProcess($writer): void
    {
        try {
            $resource = $this->objectManager->create(ResourceConnection::class);
            self::assertInstanceOf(ResourceConnection::class, $resource);
            $resource->getConnection()->query('SET SESSION innodb_lock_wait_timeout = 50');
            $aggregator = $this->objectManager->create(Aggregator::class, [
                'feed' => $this->objectManager->create(StatRecordFeed::class, ['resource' => $resource]),
                'ledger' => $this->objectManager->create(StatTables::class, ['resource' => $resource]),
                'watermark' => $this->objectManager->create(StatWatermark::class, ['resource' => $resource]),
                'lock' => new FreeLock(),
                'clock' => new FixedClock(time()),
            ]);
            if (!$aggregator instanceof AggregatorInterface) {
                throw new \LogicException('The container did not build the aggregator.');
            }
            $answer = ['counted' => $aggregator->aggregate()];
        } catch (\Throwable $exception) {
            $answer = ['error' => get_class($exception) . ': ' . $exception->getMessage()];
        }
        try {
            fwrite($writer, (string) json_encode($answer));
            fclose($writer);
        } finally {
            posix_kill(posix_getpid(), SIGKILL);
        }
    }

    /**
     * Insert a committed record of the test and remember it for the cleanup
     *
     * @param int $storeId
     * @param int $recordedAt
     * @param string $method
     * @param string $codes
     * @param bool $test whether the record is a test record
     * @return int
     */
    private function record(int $storeId, int $recordedAt, string $method, string $codes, bool $test = false): int
    {
        $id = $this->tables->insertRecord($storeId, $recordedAt, $method, $codes, $test);
        $this->recordIds[] = $id;

        return $id;
    }

    /**
     * The real watermark behind a probe
     *
     * @return WatermarkProbe
     */
    private function probe(): WatermarkProbe
    {
        $watermark = $this->objectManager->get(WatermarkInterface::class);
        self::assertInstanceOf(StatWatermark::class, $watermark);
        $probe = $this->objectManager->create(WatermarkProbe::class, ['inner' => $watermark]);
        self::assertInstanceOf(WatermarkProbe::class, $probe);

        return $probe;
    }

    /**
     * The aggregator the container builds, on a clock the test sets, and on another watermark or lock when given
     *
     * @param int $now
     * @param WatermarkInterface|null $watermark
     * @param FreeLock|null $lock
     * @return AggregatorInterface
     */
    private function aggregator(
        int $now,
        ?WatermarkInterface $watermark = null,
        ?FreeLock $lock = null
    ): AggregatorInterface {
        $arguments = ['clock' => new FixedClock($now)];
        if ($watermark !== null) {
            $arguments['watermark'] = $watermark;
        }
        if ($lock !== null) {
            $arguments['lock'] = $lock;
        }
        $aggregator = $this->objectManager->create(Aggregator::class, $arguments);
        self::assertInstanceOf(AggregatorInterface::class, $aggregator);

        return $aggregator;
    }
}
