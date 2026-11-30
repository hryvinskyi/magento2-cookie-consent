<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Cron;

use Hryvinskyi\CookieConsent\Model\Rule\Hit\HitPrunerInterface;

/**
 * Removes the rule hit counts no reader looks at any more
 */
class PruneRuleHits
{
    /**
     * @param HitPrunerInterface $pruner
     */
    public function __construct(private readonly HitPrunerInterface $pruner)
    {
    }

    /**
     * Cron entry point
     *
     * @return void
     */
    public function execute(): void
    {
        $this->pruner->prune();
    }
}
