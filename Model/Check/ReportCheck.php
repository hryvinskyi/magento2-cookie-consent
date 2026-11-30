<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Check;

use Magento\Framework\Serialize\SerializerInterface;
use Psr\Clock\ClockInterface;

/**
 * Takes the report under the run's lock: anything refused rolls the run back to where it was
 *
 * @phpstan-import-type CheckAnswer from CheckLoop
 */
class ReportCheck implements ReportCheckInterface
{
    /**
     * @param CheckTokenInterface $token
     * @param CheckRunStoreInterface $runs
     * @param CheckLoop $loop
     * @param SerializerInterface $serializer plain JSON
     * @param ClockInterface $clock
     */
    public function __construct(
        private readonly CheckTokenInterface $token,
        private readonly CheckRunStoreInterface $runs,
        private readonly CheckLoop $loop,
        private readonly SerializerInterface $serializer,
        private readonly ClockInterface $clock
    ) {
    }

    /**
     * @inheritDoc
     */
    public function report(string $token, callable $body, int $storeId): array
    {
        if (!$this->token->isWellFormed($token)) {
            throw new CheckReportRefusedException('The check report carries no token.');
        }
        $now = $this->clock->now()->getTimestamp();
        $answer = null;
        $this->runs->updateByToken(
            $this->token->hash($token),
            function (CheckRun $run) use ($body, $storeId, $now, &$answer): void {
                if (!$run->isOpenAt($now)) {
                    throw new CheckReportRefusedException('The check report names no running run.');
                }
                $answer = $run->getStoreId() === $storeId
                    ? $this->answer($run, $this->decoded($body()), $now)
                    : $this->loop->servedElsewhere($run, $now);
            }
        );
        if ($answer === null) {
            throw new CheckReportRefusedException('The check report names no run.');
        }

        return $answer;
    }

    /**
     * The run's answer to the report
     *
     * @param CheckRun $run
     * @param array<mixed> $report
     * @param int $now
     * @return CheckAnswer
     */
    private function answer(CheckRun $run, array $report, int $now): array
    {
        try {
            return $this->loop->answer($run, $report, $now);
        } catch (CheckMoveRefusedException $e) {
            if ($e->getReason() === CheckMoveRefusedException::OUT_OF_ORDER) {
                throw new InvalidCheckReportException('The run waits for another stage.', 0, $e);
            }
            throw new CheckReportRefusedException('The check report names no running run.', 0, $e);
        }
    }

    /**
     * The body as a JSON object
     *
     * @param string $body
     * @return array<mixed>
     */
    private function decoded(string $body): array
    {
        if (strlen($body) > self::BODY_LIMIT) {
            throw new InvalidCheckReportException('The check report is larger than its limit.');
        }
        try {
            $decoded = $this->serializer->unserialize($body);
        } catch (\InvalidArgumentException $e) {
            throw new InvalidCheckReportException('The check report is not JSON.', 0, $e);
        }
        if (!is_array($decoded) || (array_is_list($decoded) && $decoded !== [])) {
            throw new InvalidCheckReportException('The check report is not a JSON object.');
        }

        return $decoded;
    }
}
