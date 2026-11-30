<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Status;

use Hryvinskyi\CookieConsent\Model\Milestone\MilestonesInterface;

/**
 * Keeps the switch-on moments as milestones, one code per scope and one for the first moment ever
 */
class SwitchOnMoments implements SwitchOnMomentsInterface
{
    /** The milestone of the first switch-on ever */
    public const FIRST = 'banner_first_on';

    /**
     * Each scope that keeps a moment → its milestone code, the scope id taking the place of `%d`
     *
     * @var array<string, string>
     */
    private const CODES = [
        self::SCOPE_DEFAULT => 'banner_on_default',
        self::SCOPE_WEBSITES => 'banner_on_website_%d',
        self::SCOPE_STORES => 'banner_on_store_%d',
    ];

    /**
     * @param MilestonesInterface $milestones
     */
    public function __construct(private readonly MilestonesInterface $milestones)
    {
    }

    /**
     * @inheritDoc
     */
    public function switchedOn(string $scope, int $scopeId, int $at): void
    {
        $code = $this->code($scope, $scopeId);
        if ($code === null) {
            return;
        }
        $this->milestones->record($code, $at);
        if ($this->milestones->get(self::FIRST) === null) {
            $this->milestones->record(self::FIRST, $at);
        }
    }

    /**
     * @inheritDoc
     */
    public function switchedOff(string $scope, int $scopeId): void
    {
        $code = $this->code($scope, $scopeId);
        if ($code !== null) {
            $this->milestones->clear($code);
        }
    }

    /**
     * @inheritDoc
     */
    public function forStore(int $storeId, int $websiteId): ?int
    {
        return $this->milestones->get(sprintf(self::CODES[self::SCOPE_STORES], $storeId))
            ?? $this->milestones->get(sprintf(self::CODES[self::SCOPE_WEBSITES], $websiteId))
            ?? $this->milestones->get(self::CODES[self::SCOPE_DEFAULT]);
    }

    /**
     * @inheritDoc
     */
    public function firstSwitchedOn(): ?int
    {
        return $this->milestones->get(self::FIRST);
    }

    /**
     * The milestone code of a scope; null for a scope that keeps no moment
     *
     * @param string $scope
     * @param int $scopeId
     * @return string|null
     */
    private function code(string $scope, int $scopeId): ?string
    {
        $pattern = self::CODES[$scope] ?? null;

        return $pattern === null || $scopeId < 0 ? null : sprintf($pattern, $scopeId);
    }
}
