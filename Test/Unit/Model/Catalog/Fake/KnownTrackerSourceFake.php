<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Unit\Model\Catalog\Fake;

use Hryvinskyi\CookieConsent\Api\Data\KnownTrackerInterface;
use Hryvinskyi\CookieConsent\Api\KnownTrackerSourceInterface;

/**
 * A catalogue that answers what it is given: its entries, anything a broken catalogue could return, or a failure
 */
class KnownTrackerSourceFake implements KnownTrackerSourceInterface
{
    /**
     * @param string $code
     * @param array<mixed> $trackers returned as they are, whatever they hold
     * @param \Throwable|null $failure thrown by trackers() when given
     * @param bool $codeFails whether getCode() throws the failure instead
     */
    public function __construct(
        private readonly string $code,
        private readonly array $trackers = [],
        private readonly ?\Throwable $failure = null,
        private readonly bool $codeFails = false
    ) {
    }

    public function getCode(): string
    {
        if ($this->codeFails && $this->failure !== null) {
            throw $this->failure;
        }

        return $this->code;
    }

    public function getLabel(): string
    {
        return 'Fake catalogue';
    }

    public function trackers(): array
    {
        if ($this->failure !== null) {
            throw $this->failure;
        }

        /** @var list<KnownTrackerInterface> $trackers deliberately unchecked: a broken catalogue may return anything */
        $trackers = $this->trackers;

        return $trackers;
    }
}
