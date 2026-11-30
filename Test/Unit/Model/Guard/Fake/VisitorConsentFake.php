<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Unit\Model\Guard\Fake;

use Hryvinskyi\CookieConsent\Api\Data\ConsentInterface;
use Hryvinskyi\CookieConsent\Api\Data\DecisionMethod;
use Hryvinskyi\CookieConsent\Api\VisitorConsentInterface;
use Hryvinskyi\CookieConsent\Model\Consent\Consent;

/**
 * The visitor's consent a test decides — the codes it allows — or the failure reading it meets, and how often it
 * was asked
 */
class VisitorConsentFake implements VisitorConsentInterface
{
    /**
     * How often the consent was read
     *
     * @var int
     */
    public int $reads = 0;

    /**
     * @param list<string> $allowed
     * @param \Throwable|null $failure
     */
    public function __construct(public array $allowed = ['necessary'], public ?\Throwable $failure = null)
    {
    }

    public function current(): ConsentInterface
    {
        ++$this->reads;
        if ($this->failure !== null) {
            throw $this->failure;
        }

        return new Consent($this->allowed, '3f2b8a5e-9c1d-4e7a-b1f0-2d6c8e4a7b90', 1794531600, DecisionMethod::Custom);
    }
}
