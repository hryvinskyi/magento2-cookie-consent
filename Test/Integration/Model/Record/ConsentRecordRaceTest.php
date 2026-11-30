<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Integration\Model\Record;

use Hryvinskyi\CookieConsent\Api\Data\ConsentRecordInterface;
use Hryvinskyi\CookieConsent\Api\Data\DecisionMethod;
use Hryvinskyi\CookieConsent\Model\Record\ConsentRecordStore;
use Hryvinskyi\CookieConsent\Model\Record\ConsentRecordStoreInterface;
use Hryvinskyi\CookieConsent\Model\ResourceModel\Record;
use Hryvinskyi\CookieConsent\Test\Integration\Model\Record\Fixture\Records;
use Hryvinskyi\CookieConsent\Test\Integration\Model\Record\Fixture\RecordTableRows;
use Magento\Framework\App\ResourceConnection;
use Magento\Framework\Model\ResourceModel\Db\Context;
use Magento\TestFramework\Fixture\DbIsolation;
use Magento\TestFramework\Helper\Bootstrap;
use PHPUnit\Framework\TestCase;

/**
 * Two connections write the same new consent id at the same moment, and the table holds one row
 *
 * The first connection writes its record inside a transaction it keeps open, so it holds the new row's lock. A
 * second process, on a database connection of its own, then asks the store to write another record under the same
 * id; its insert has to wait for that lock. The test watches the server until the second statement is seen
 * running, commits the first transaction, and reads what the second process got back over a socket pair. A store
 * that selected before inserting would have found nothing in the second process and failed on the unique key.
 *
 * The second process is a fork of this one. It must not touch the connection it inherited, so it builds its own
 * resource connection, and it ends with SIGKILL: no destructor or shutdown function of the forked test runner may
 * run and close the connection the first process still uses.
 *
 * The test commits, so it runs without the framework's isolation and deletes the row it wrote.
 */
#[DbIsolation(false)]
class ConsentRecordRaceTest extends TestCase
{
    /** How long the first connection waits for the second statement to show up, in tenths of a second */
    private const WAIT_STEPS = 100;
    private const WAIT_STEP_MICROSECONDS = 100000;

    /**
     * @var string
     */
    private string $consentId = '';

    protected function setUp(): void
    {
        self::assertTrue(
            function_exists('pcntl_fork') && function_exists('posix_kill'),
            'The race needs a second process: the pcntl and posix extensions of the command line.'
        );
        $this->consentId = Records::newId();
    }

    protected function tearDown(): void
    {
        $connection = $this->rows()->connection();
        while ($connection->getTransactionLevel() > 0) {
            $connection->rollBack();
        }
        $this->rows()->delete([$this->consentId]);
    }

    public function testTwoConnectionsWritingTheSameNewIdLeaveOneRowAndTheSecondGetsTheFirstBack(): void
    {
        $first = Records::record($this->consentId);
        $second = Records::record($this->consentId, DecisionMethod::RejectAll, ['necessary'], ip: null);
        $sockets = stream_socket_pair(STREAM_PF_UNIX, STREAM_SOCK_STREAM, STREAM_IPPROTO_IP);
        self::assertIsArray($sockets);
        [$reader, $writer] = $sockets;
        $connection = $this->rows()->connection();

        $connection->beginTransaction();
        $mine = $this->store()->insertOrFind($first);
        $pid = pcntl_fork();
        self::assertNotSame(-1, $pid, 'The second process could not be started.');
        if ($pid === 0) {
            fclose($reader);
            $this->writeAsSecondConnection($writer, $second);
        }
        fclose($writer);
        $waited = $this->waitForTheSecondInsert();
        $connection->commit();

        $answer = stream_get_contents($reader);
        fclose($reader);
        pcntl_waitpid($pid, $status);

        self::assertTrue($waited, 'The second insert was never seen waiting on the first.');
        self::assertTrue($mine->isCreated());
        $theirs = json_decode((string) $answer, true);
        self::assertIsArray($theirs, 'The second process answered nothing: ' . var_export($answer, true));
        $error = $theirs['error'] ?? null;
        self::assertNull($error, is_string($error) ? $error : '');
        self::assertFalse($theirs['created'] ?? null, 'The second write reports that it created nothing.');
        self::assertSame('accept_all', $theirs['method'] ?? null, 'The second write gets the first record back.');
        self::assertSame(1, $this->rows()->count($this->consentId));
        self::assertFalse($second->sameDecisionAs($mine->getRecord()));
    }

    /**
     * In the forked process: write the record through a store on a connection of its own, report, and die
     *
     * @param resource $writer
     * @param ConsentRecordInterface $record
     * @return void
     */
    private function writeAsSecondConnection($writer, ConsentRecordInterface $record): void
    {
        try {
            $objectManager = Bootstrap::getObjectManager();
            $resource = $objectManager->create(ResourceConnection::class);
            $context = $objectManager->create(Context::class, ['resource' => $resource]);
            $rows = $objectManager->create(Record::class, ['context' => $context]);
            $store = $objectManager->create(ConsentRecordStore::class, ['rows' => $rows]);
            if (!$store instanceof ConsentRecordStoreInterface) {
                throw new \LogicException('The container did not build the record store.');
            }
            $stored = $store->insertOrFind($record);
            $answer = ['created' => $stored->isCreated(), 'method' => $stored->getRecord()->getMethod()->value];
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
    private function waitForTheSecondInsert(): bool
    {
        $connection = $this->rows()->connection();
        $select = $connection->select()
            ->from('information_schema.PROCESSLIST', ['ID'])
            ->where('ID <> CONNECTION_ID()')
            ->where('INFO LIKE ?', '%INSERT INTO%' . $this->rows()->table() . '%');
        for ($step = 0; $step < self::WAIT_STEPS; ++$step) {
            if ($connection->fetchCol($select) !== []) {
                return true;
            }
            usleep(self::WAIT_STEP_MICROSECONDS);
        }

        return false;
    }

    private function store(): ConsentRecordStoreInterface
    {
        $store = Bootstrap::getObjectManager()->get(ConsentRecordStoreInterface::class);
        self::assertInstanceOf(ConsentRecordStoreInterface::class, $store);

        return $store;
    }

    private function rows(): RecordTableRows
    {
        $rows = Bootstrap::getObjectManager()->get(RecordTableRows::class);
        self::assertInstanceOf(RecordTableRows::class, $rows);

        return $rows;
    }
}
