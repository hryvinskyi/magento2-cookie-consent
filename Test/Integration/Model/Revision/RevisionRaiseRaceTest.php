<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Integration\Model\Revision;

use Hryvinskyi\CookieConsent\Api\Data\RevisionCause;
use Hryvinskyi\CookieConsent\Api\RevisionRaiseInterface;
use Hryvinskyi\CookieConsent\Model\ResourceModel\Revision;
use Hryvinskyi\CookieConsent\Model\Revision\PolicyRevision;
use Hryvinskyi\CookieConsent\Test\Integration\Fixture\RevisionHistoryRows;
use Magento\Framework\App\ResourceConnection;
use Magento\Framework\Model\ResourceModel\Db\Context;
use Magento\TestFramework\Fixture\DbIsolation;
use Magento\TestFramework\Helper\Bootstrap;
use PHPUnit\Framework\TestCase;

/**
 * Two connections raise from the same seen revision at the same moment, and the history gains one row
 *
 * The first connection raises inside a transaction it keeps open, so it holds the claimed row's lock. A second
 * process, on a database connection of its own, then raises from the same revision; it read the history before the
 * first one committed, so its claim of the same number has to wait for that lock. The test watches the server until
 * the second statement is seen running, commits the first transaction, and reads what the second process got back
 * over a socket pair: not raised, with the number the first one claimed.
 *
 * The second process is a fork of this one. It must not touch the connection it inherited, so it builds its own
 * resource connection, and it ends with SIGKILL: no destructor or shutdown function of the forked test runner may
 * run and close the connection the first process still uses.
 *
 * The test commits, so it runs without the framework's isolation and deletes the rows it wrote.
 */
#[DbIsolation(false)]
class RevisionRaiseRaceTest extends TestCase
{
    /** How long the first connection waits for the second statement to show up, in tenths of a second */
    private const WAIT_STEPS = 100;
    private const WAIT_STEP_MICROSECONDS = 100000;

    /**
     * @var int|null the highest revision before the test
     */
    private ?int $highestBefore = null;

    protected function setUp(): void
    {
        self::assertTrue(
            function_exists('pcntl_fork') && function_exists('posix_kill'),
            'The race needs a second process: the pcntl and posix extensions of the command line.'
        );
        $this->highestBefore = $this->rows()->highest();
    }

    protected function tearDown(): void
    {
        $connection = $this->rows()->connection();
        while ($connection->getTransactionLevel() > 0) {
            $connection->rollBack();
        }
        $this->rows()->deleteAbove($this->highestBefore);
    }

    public function testTwoConnectionsRaisingFromTheSameRevisionWriteOneRowAndTheSecondIsNotRaised(): void
    {
        $seen = $this->rows()->highest() ?? PolicyRevision::FIRST;
        $sockets = stream_socket_pair(STREAM_PF_UNIX, STREAM_SOCK_STREAM, STREAM_IPPROTO_IP);
        self::assertIsArray($sockets);
        [$reader, $writer] = $sockets;
        $connection = $this->rows()->connection();

        $connection->beginTransaction();
        $mine = $this->raise()->raiseFrom($seen, RevisionCause::Manual, 'First');
        $pid = pcntl_fork();
        self::assertNotSame(-1, $pid, 'The second process could not be started.');
        if ($pid === 0) {
            fclose($reader);
            $this->raiseAsSecondConnection($writer, $seen);
        }
        fclose($writer);
        $waited = $this->waitForTheSecondClaim();
        $connection->commit();

        $answer = stream_get_contents($reader);
        fclose($reader);
        pcntl_waitpid($pid, $status);

        self::assertTrue($waited, 'The second claim was never seen waiting on the first.');
        self::assertTrue($mine->isRaised());
        self::assertSame($seen + 1, $mine->getRevision());
        $theirs = json_decode((string) $answer, true);
        self::assertIsArray($theirs, 'The second process answered nothing: ' . var_export($answer, true));
        $error = $theirs['error'] ?? null;
        self::assertNull($error, is_string($error) ? $error : '');
        self::assertFalse($theirs['raised'] ?? null, 'The second raise reports that it raised nothing.');
        self::assertSame($seen + 1, $theirs['revision'] ?? null, 'The second raise answers the first one\'s number.');
        self::assertSame(
            [['revision' => $seen + 1, 'cause' => 'manual', 'detail' => 'First']],
            $this->rows()->above($seen)
        );
    }

    /**
     * In the forked process: raise through a policy revision on a connection of its own, report, and die
     *
     * @param resource $writer
     * @param int $seen
     * @return void
     */
    private function raiseAsSecondConnection($writer, int $seen): void
    {
        try {
            $objectManager = Bootstrap::getObjectManager();
            $resource = $objectManager->create(ResourceConnection::class);
            $context = $objectManager->create(Context::class, ['resource' => $resource]);
            $history = $objectManager->create(Revision::class, ['context' => $context]);
            $raise = $objectManager->create(PolicyRevision::class, ['history' => $history]);
            if (!$raise instanceof RevisionRaiseInterface) {
                throw new \LogicException('The container did not build the policy revision.');
            }
            $result = $raise->raiseFrom($seen, RevisionCause::Manual, 'Second');
            $answer = ['raised' => $result->isRaised(), 'revision' => $result->getRevision()];
        } catch (\Throwable $exception) {
            $answer = ['error' => get_class($exception) . ': ' . $exception->getMessage()];
        }
        fwrite($writer, (string) json_encode($answer));
        fclose($writer);
        posix_kill(posix_getpid(), SIGKILL);
        throw new \LogicException('A process that killed itself kept running.');
    }

    /**
     * Wait until the server shows the second process's insert running, which it does while it waits on the lock
     *
     * Another connection's statement is visible in the process list to the same database user.
     *
     * @return bool whether it was seen
     */
    private function waitForTheSecondClaim(): bool
    {
        $connection = $this->rows()->connection();
        $resource = Bootstrap::getObjectManager()->get(ResourceConnection::class);
        self::assertInstanceOf(ResourceConnection::class, $resource);
        $select = $connection->select()
            ->from('information_schema.PROCESSLIST', ['ID'])
            ->where('ID <> CONNECTION_ID()')
            ->where('INFO LIKE ?', '%INSERT INTO%' . $resource->getTableName(Revision::TABLE) . '%');
        for ($step = 0; $step < self::WAIT_STEPS; ++$step) {
            if ($connection->fetchCol($select) !== []) {
                return true;
            }
            usleep(self::WAIT_STEP_MICROSECONDS);
        }

        return false;
    }

    private function raise(): RevisionRaiseInterface
    {
        $raise = Bootstrap::getObjectManager()->get(RevisionRaiseInterface::class);
        self::assertInstanceOf(RevisionRaiseInterface::class, $raise);

        return $raise;
    }

    private function rows(): RevisionHistoryRows
    {
        $rows = Bootstrap::getObjectManager()->get(RevisionHistoryRows::class);
        self::assertInstanceOf(RevisionHistoryRows::class, $rows);

        return $rows;
    }
}
