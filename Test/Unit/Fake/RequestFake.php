<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Unit\Fake;

use Hryvinskyi\CookieConsent\Model\Request\ConsentCookieInterface;
use Hryvinskyi\CookieConsent\Model\Request\CurrentStoreInterface;
use Hryvinskyi\CookieConsent\Model\Request\PrivacySignalInterface;
use Psr\Clock\ClockInterface;

/**
 * One request as the visitor's consent reads it: its store, its consent cookie, its privacy signal, and the time
 *
 * Counts every read, so a test sees what a second question reads again.
 */
class RequestFake implements CurrentStoreInterface, ConsentCookieInterface, PrivacySignalInterface, ClockInterface
{
    /**
     * @var int
     */
    public int $cookieReads = 0;

    /**
     * @var int
     */
    public int $signalReads = 0;

    /**
     * @var int
     */
    public int $clockReads = 0;

    public function __construct(
        public int $storeId = 1,
        public ?string $cookie = null,
        public bool $signal = false,
        public int $now = 1794528000
    ) {
    }

    public function id(): int
    {
        return $this->storeId;
    }

    public function value(): ?string
    {
        ++$this->cookieReads;

        return $this->cookie;
    }

    public function isRaised(): bool
    {
        ++$this->signalReads;

        return $this->signal;
    }

    public function now(): \DateTimeImmutable
    {
        ++$this->clockReads;

        return new \DateTimeImmutable('@' . $this->now);
    }
}
