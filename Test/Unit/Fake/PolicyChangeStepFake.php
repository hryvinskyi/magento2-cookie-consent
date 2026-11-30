<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Unit\Fake;

use Hryvinskyi\CookieConsent\Model\PolicyChange\StepInterface;

/**
 * Records the stores of every call into a shared journal under its name, and throws afterwards when told to
 */
class PolicyChangeStepFake implements StepInterface
{
    /**
     * @param StepJournal $journal
     * @param string $name
     * @param bool $fails
     */
    public function __construct(
        private readonly StepJournal $journal,
        private readonly string $name,
        private readonly bool $fails = false
    ) {
    }

    public function apply(array $storeIds): void
    {
        $this->journal->record($this->name, $storeIds);
        if ($this->fails) {
            throw new \RuntimeException('The step ' . $this->name . ' failed.');
        }
    }
}
