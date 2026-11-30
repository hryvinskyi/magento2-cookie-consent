<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Unit\Model\Suggestion;

use Hryvinskyi\CookieConsent\Api\Data\AdviceInterface;
use Hryvinskyi\CookieConsent\Api\Data\ObservationInterface;
use Hryvinskyi\CookieConsent\Api\ObservationAdvisorInterface;
use Hryvinskyi\CookieConsent\Model\Consent\CategoryCodeGrammar;
use Hryvinskyi\CookieConsent\Model\Suggestion\AdvisorPool;
use Hryvinskyi\CookieConsent\Test\Unit\Fake\LoggerFake;
use Hryvinskyi\CookieConsent\Test\Unit\Model\Suggestion\Fake\AdviceFactoryFake;
use Hryvinskyi\CookieConsent\Test\Unit\Model\Suggestion\Fake\ScriptedAdvisor;
use PHPUnit\Framework\TestCase;
use Psr\Log\LogLevel;

/**
 * The pool keeps its order, leaves out an item at fault and logs it with its name, and reads its items once
 */
class AdvisorPoolTest extends TestCase
{
    /**
     * @var LoggerFake
     */
    private LoggerFake $logger;

    protected function setUp(): void
    {
        $this->logger = new LoggerFake();
    }

    public function testAdvisorsComeKeyedByCodeInPoolOrderWithTheirLimits(): void
    {
        $pool = $this->pool(['catalog' => $this->advisor('catalog', 0), 'ai' => $this->advisor('ai', 3)]);

        self::assertSame(['catalog', 'ai'], array_keys($pool->advisors()));
        self::assertSame(['catalog' => 0, 'ai' => 3], $pool->maxAttempts());
        self::assertSame([], $this->logger->records);
    }

    public function testAnItemAtFaultIsLeftOutAndLoggedWithItsPoolName(): void
    {
        $throwing = new class implements ObservationAdvisorInterface {
            public function getCode(): string
            {
                throw new \RuntimeException('broken');
            }

            public function getMaxAttempts(): int
            {
                return 0;
            }

            public function advise(ObservationInterface $observation): AdviceInterface
            {
                return (new AdviceFactoryFake())->nothing();
            }
        };
        $pool = $this->pool([
            'catalog' => $this->advisor('catalog', 0),
            'not_an_advisor' => new \stdClass(),
            'bad_code' => $this->advisor('Bad Code', 0),
            'negative' => $this->advisor('negative', -1),
            'duplicate' => $this->advisor('catalog', 2),
            'throwing' => $throwing,
            'last' => $this->advisor('last', 1),
        ]);

        self::assertSame(['catalog', 'last'], array_keys($pool->advisors()));
        self::assertSame(['catalog' => 0, 'last' => 1], $pool->maxAttempts());
        self::assertSame(
            ['not_an_advisor', 'bad_code', 'negative', 'duplicate', 'throwing'],
            array_map(static fn (array $record): mixed => $record['context']['advisor'], $this->logger->records)
        );
        foreach ($this->logger->records as $record) {
            self::assertSame(LogLevel::CRITICAL, $record['level']);
        }
    }

    public function testThePoolIsReadOncePerProcess(): void
    {
        $pool = $this->pool(['bad' => $this->advisor('Bad', 0)]);

        $pool->advisors();
        $pool->advisors();
        $pool->maxAttempts();

        self::assertCount(1, $this->logger->records);
    }

    /**
     * @param array<string, mixed> $items
     */
    private function pool(array $items): AdvisorPool
    {
        return new AdvisorPool(new CategoryCodeGrammar(), $this->logger, $items);
    }

    private function advisor(string $code, int $maxAttempts): ScriptedAdvisor
    {
        return new ScriptedAdvisor(
            $code,
            $maxAttempts,
            [static fn (): AdviceInterface => (new AdviceFactoryFake())->nothing()]
        );
    }
}
