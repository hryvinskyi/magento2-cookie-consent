<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Unit\Model\Config\Backend\Fake;

use Hryvinskyi\CookieConsent\Api\Exception\TrackerRuleException;
use Hryvinskyi\CookieConsent\Api\Exception\TrackerRuleReason;
use Hryvinskyi\CookieConsent\Model\Tracker\OwnTrackerMoveInterface;

/**
 * Records each move it is asked for; refuses every move with the reason given
 */
class OwnTrackerMoveFake implements OwnTrackerMoveInterface
{
    /**
     * Each move asked for: the old name and the new one
     *
     * @var list<array{0: string, 1: string}>
     */
    public array $moves = [];

    public function __construct(public ?TrackerRuleReason $refusal = null)
    {
    }

    public function moveTo(string $from, string $to): bool
    {
        $this->moves[] = [$from, $to];
        if ($this->refusal !== null) {
            throw new TrackerRuleException($this->refusal);
        }

        return true;
    }
}
