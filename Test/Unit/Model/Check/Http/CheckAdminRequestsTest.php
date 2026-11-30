<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Unit\Model\Check\Http;

use Hryvinskyi\AdminSetupWizard\Api\Exception\InvalidWizardRequestException;
use Hryvinskyi\CookieConsent\Model\Check\CheckRefusedException;
use Hryvinskyi\CookieConsent\Model\Check\Http\CheckAdminRequests;
use Magento\Backend\Model\Auth\Session;
use PHPUnit\Framework\TestCase;

/**
 * The ids an admin endpoint of the check reads, and a refusal of the check answered as the wizard's
 */
class CheckAdminRequestsTest extends TestCase
{
    /** @var CheckAdminRequests */
    private CheckAdminRequests $requests;

    protected function setUp(): void
    {
        $this->requests = new CheckAdminRequests($this->createMock(Session::class));
    }

    public function testIdsAreReadAsNumbersOrDigits(): void
    {
        self::assertSame(3, $this->requests->storeId(['store_id' => 3]));
        self::assertSame(7, $this->requests->runId(['run_id' => '7']));
    }

    /**
     * @return array<string, array{0: array<string, mixed>}>
     */
    public static function missingIds(): array
    {
        return [
            'absent' => [[]],
            'zero' => [['store_id' => 0, 'run_id' => 0]],
            'negative' => [['store_id' => -1, 'run_id' => '-1']],
            'text' => [['store_id' => 'one', 'run_id' => '1.5']],
            'list' => [['store_id' => [1], 'run_id' => [1]]],
        ];
    }

    /**
     * @dataProvider missingIds
     * @param array<string,mixed> $body
     */
    public function testABodyWithoutAnIdIsRefusedLikeAnIdThatNamesNothing(array $body): void
    {
        $store = $this->reason(fn (): int => $this->requests->storeId($body));
        $run = $this->reason(fn (): int => $this->requests->runId($body));

        self::assertSame(CheckRefusedException::UNKNOWN_STORE, $store);
        self::assertSame(CheckRefusedException::UNKNOWN_RUN, $run);
    }

    public function testARefusalOfTheCheckIsAnsweredAsTheWizardsWithItsReason(): void
    {
        self::assertSame(
            CheckRefusedException::TEST_MODE_OFF,
            $this->reason(fn (): array => $this->requests->refusalsAnswered(static function (): array {
                throw new CheckRefusedException(CheckRefusedException::TEST_MODE_OFF);
            }))
        );
        self::assertSame(['ok' => true], $this->requests->refusalsAnswered(static fn (): array => ['ok' => true]));
    }

    /**
     * The reason the work is refused with
     *
     * @param callable():mixed $work
     * @return string
     */
    private function reason(callable $work): string
    {
        try {
            $work();
        } catch (InvalidWizardRequestException $e) {
            return $e->getReason();
        }
        self::fail('The work was not refused.');
    }
}
