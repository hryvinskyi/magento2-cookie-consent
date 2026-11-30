<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Integration\Fixture;

use Hryvinskyi\CookieConsent\Model\PolicyChange\StepInterface;

/**
 * A policy-change step that only records the stores of every call
 */
class RecordingStep implements StepInterface
{
    /**
     * @var list<list<int>>
     */
    public array $calls = [];

    /**
     * @inheritDoc
     */
    public function apply(array $storeIds): void
    {
        $this->calls[] = $storeIds;
    }
}
