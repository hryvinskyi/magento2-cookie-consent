<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Unit\Model\Check;

use Hryvinskyi\CookieConsent\Api\Data\ConsentModel;
use Hryvinskyi\CookieConsent\Model\Check\CheckOutcome;
use Hryvinskyi\CookieConsent\Model\Check\CheckReportRefusedException;
use Hryvinskyi\CookieConsent\Model\Check\CheckRun;
use Hryvinskyi\CookieConsent\Model\Check\InvalidCheckReportException;
use Hryvinskyi\CookieConsent\Test\Unit\Model\Check\Fake\RecordFake;
use PHPUnit\Framework\TestCase;

/**
 * The report loop as the agent drives it: the shared contract's loop replayed body by body, a report out of order,
 * the stages a store's settings leave out, and every way a token is refused
 */
class ReportCheckTest extends TestCase
{
    /** @var CheckContract */
    private CheckContract $contract;

    /** @var CheckKit */
    private CheckKit $kit;

    protected function setUp(): void
    {
        $this->contract = new CheckContract();
        $this->kit = new CheckKit();
    }

    public function testEveryStageAnswersTheContractsInstructionInOrder(): void
    {
        $token = $this->token();
        $run = $this->kit->run($this->contract->pages(), $token);
        $this->kit->records->records[$this->contract->recordedConsentId()] = new RecordFake(
            $this->contract->recordedConsentId(),
            CheckKit::STORE_ID,
            CheckKit::REVISION
        );

        foreach ($this->contract->loop() as $index => $exchange) {
            self::assertSame(
                $exchange['answer'],
                $this->report($token, $exchange['body']),
                'The answer to report ' . $index
            );
        }

        $stored = $this->kit->runs->runs[(int) $run->getId()];
        self::assertSame(CheckOutcome::Finished, $stored->getStoredOutcome());
        self::assertSame(['/', '/gear.html'], $stored->getPages());
        self::assertSame(
            $this->contract->results(),
            array_map(static fn (array $result): string => $result['status'], $stored->getResults())
        );
    }

    public function testAReportOfAnotherStageIsRefusedAndLeavesTheRunWhereItWas(): void
    {
        $token = $this->token();
        $run = $this->kit->run(['/'], $token);
        $loop = $this->contract->loop();
        $this->report($token, $loop[0]['body']);

        try {
            $this->report($token, $this->contract->outOfOrder()['body']);
            self::fail('A report of another stage was taken.');
        } catch (InvalidCheckReportException) {
            $stored = $this->kit->runs->runs[(int) $run->getId()];
            self::assertSame(1, $stored->getPosition());
            self::assertCount(1, $stored->getReports());
        }

        self::assertSame($loop[1]['answer'], $this->report($token, $loop[1]['body']));
    }

    public function testThePrivacySignalStageIsLeftOutWhenTheStoreIgnoresTheSignal(): void
    {
        $token = $this->token();
        $run = $this->kit->run(['/'], $token, ConsentModel::OptIn, false);

        self::assertNotContains('gpc', array_column($this->kit->plan->steps($run), 'stage'));
        self::assertSame(['plan' => ['pages' => ['/'], 'settle' => 1500, 'signal' => false]], array_intersect_key(
            $this->report($token, ['stage' => 'start', 'page' => '/']),
            ['plan' => true]
        ));
    }

    public function testRejectingIsLeftOutWhereTheBannerOnlyInforms(): void
    {
        $run = $this->kit->run(['/'], $this->token(), ConsentModel::Notice);

        self::assertSame(
            ['start', 'inventory', 'cleared', 'before', 'inventory', 'cleared', 'accept', 'gpc'],
            array_column($this->kit->plan->steps($run), 'stage')
        );
    }

    public function testAReportBeyondTheLimitIsRefusedLikeAnUnknownToken(): void
    {
        $token = $this->token();
        $report = $this->kit->reader->read(['stage' => 'before', 'page' => '/'], []);
        $this->kit->runs->add(new CheckRun(
            CheckKit::STORE_ID,
            9,
            $this->kit->token->hash($token),
            'f',
            'opt_in',
            true,
            ['/'],
            $this->kit->clock->now()->getTimestamp(),
            CheckOutcome::Running,
            3,
            array_fill(0, CheckRun::REPORT_LIMIT, $report),
            [],
            [],
            '',
            $this->kit->clock->now()->getTimestamp()
        ), $this->kit->clock->now()->getTimestamp());

        $this->expectException(CheckReportRefusedException::class);

        $this->report($token, ['stage' => 'before', 'page' => '/']);
    }

    public function testOnlyTheTokensHashIsKept(): void
    {
        $token = $this->token();
        $run = $this->kit->run(['/'], $token);

        self::assertNotSame($token, $run->getTokenHash());
        self::assertSame(hash('sha256', $token, true), $run->getTokenHash());
    }

    public function testAnUnknownTokenIsRefused(): void
    {
        $this->kit->run(['/'], $this->token());

        $this->expectException(CheckReportRefusedException::class);

        $refused = $this->contract->refused();
        $this->report($refused['token'], $refused['body']);
    }

    public function testATokenOfARunThatHeardNothingForTenMinutesIsRefused(): void
    {
        $token = $this->token();
        $this->kit->run(['/'], $token);
        $this->kit->clock->now += CheckRun::START_TIMEOUT + 1;

        $this->expectException(CheckReportRefusedException::class);

        $this->report($token, ['stage' => 'start', 'page' => '/']);
    }

    public function testATokenOfARunSilentForTwoMinutesAfterItsLastReportIsRefused(): void
    {
        $token = $this->token();
        $this->kit->run(['/'], $token);
        $this->report($token, ['stage' => 'start', 'page' => '/']);
        $this->kit->clock->now += CheckRun::REPORT_TIMEOUT + 1;

        $this->expectException(CheckReportRefusedException::class);

        $this->report($token, ['stage' => 'inventory', 'page' => '/']);
    }

    public function testATokenOfAFinishedRunIsRefused(): void
    {
        $token = $this->token();
        $run = $this->kit->run(['/'], $token);
        $this->kit->runs->runs[(int) $run->getId()]->finish([], $this->kit->clock->now()->getTimestamp());

        $this->expectException(CheckReportRefusedException::class);

        $this->report($token, ['stage' => 'start', 'page' => '/']);
    }

    public function testATokenOfAStoppedRunIsRefused(): void
    {
        $token = $this->token();
        $run = $this->kit->run(['/'], $token);
        $this->kit->runs->runs[(int) $run->getId()]->stop([], $this->kit->clock->now()->getTimestamp());

        $this->expectException(CheckReportRefusedException::class);

        $this->report($token, ['stage' => 'start', 'page' => '/']);
    }

    public function testATokenOfAnotherShapeIsRefusedBeforeTheBodyIsRead(): void
    {
        $read = false;

        try {
            $this->kit->reports()->report('not a token', static function () use (&$read): string {
                $read = true;

                return '{}';
            }, CheckKit::STORE_ID);
            self::fail('A malformed token was taken.');
        } catch (CheckReportRefusedException) {
            self::assertFalse($read);
        }
    }

    public function testABodyLargerThanItsLimitIsRefused(): void
    {
        $token = $this->token();
        $this->kit->run(['/'], $token);

        $this->expectException(InvalidCheckReportException::class);

        $body = '{"stage":"start","page":"' . str_repeat('a', 70000) . '"}';
        $this->kit->reports()->report($token, static fn (): string => $body, CheckKit::STORE_ID);
    }

    public function testAReportCarryingAnErrorStopsTheRun(): void
    {
        $token = $this->token();
        $run = $this->kit->run(['/'], $token);
        $this->report($token, ['stage' => 'start', 'page' => '/']);

        self::assertSame(
            ['step' => 10, 'steps' => 10, 'next' => '', 'instruction' => ['do' => 'finish']],
            $this->report($token, ['stage' => 'inventory', 'page' => '/', 'error' => 'foreign_origin'])
        );
        $stored = $this->kit->runs->runs[(int) $run->getId()];
        self::assertSame(CheckOutcome::Stopped, $stored->getStoredOutcome());
        self::assertSame('foreign_origin', $stored->getError());
    }

    public function testAReportTakenInAnotherStoreViewStopsTheRunWithoutReadingTheBody(): void
    {
        $token = $this->token();
        $run = $this->kit->run(['/'], $token);
        $this->report($token, ['stage' => 'start', 'page' => '/']);
        $read = false;

        $answer = $this->kit->reports()->report($token, static function () use (&$read): string {
            $read = true;

            return '{}';
        }, CheckKit::STORE_ID + 1);

        self::assertSame(['step' => 10, 'steps' => 10, 'next' => '', 'instruction' => ['do' => 'finish']], $answer);
        self::assertFalse($read);
        $stored = $this->kit->runs->runs[(int) $run->getId()];
        self::assertSame(CheckOutcome::Stopped, $stored->getStoredOutcome());
        self::assertSame('other_store', $stored->getError());
        self::assertCount(1, $stored->getReports());
    }

    public function testEveryPageOfARunOfAStoreViewSharingItsAddressIsVisitedWithTheStoreParameter(): void
    {
        $this->kit->storefront->sharing = [CheckKit::STORE_ID];
        $token = $this->token();
        $this->kit->run($this->contract->pages(), $token);

        $paths = [];
        foreach ($this->contract->loop() as $exchange) {
            $instruction = $this->report($token, $exchange['body'])['instruction'] ?? [];
            if (is_array($instruction) && isset($instruction['path']) && is_string($instruction['path'])) {
                $paths[] = $instruction['path'];
            }
        }

        self::assertNotSame([], $paths);
        foreach ($paths as $path) {
            self::assertMatchesRegularExpression('#^/[^?]*\?___store=default$#', $path);
        }
    }

    /**
     * The contract's token
     *
     * @return string
     */
    private function token(): string
    {
        return $this->contract->token();
    }

    /**
     * Send a report body as the agent does
     *
     * @param string $token
     * @param array<string,mixed> $body
     * @return array<mixed>
     */
    private function report(string $token, array $body, int $storeId = CheckKit::STORE_ID): array
    {
        return $this->kit->reports()->report(
            $token,
            static fn (): string => (string) json_encode($body),
            $storeId
        );
    }
}
