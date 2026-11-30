<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Unit\Model\Statistics\Fake;

/**
 * The steps the counting fakes took, in order, so a test can see what happened inside a transaction
 */
class StepLog
{
    /**
     * @var list<string>
     */
    public array $steps = [];

    /**
     * Whether a transaction is open now
     *
     * @var bool
     */
    public bool $inTransaction = false;
}
