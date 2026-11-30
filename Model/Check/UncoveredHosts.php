<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Check;

use Hryvinskyi\CookieConsent\Api\Exception\PolicyUnavailableException;
use Hryvinskyi\CookieConsent\Api\RuleSetInterface;
use Hryvinskyi\CookieConsent\Api\StoreRuleSetInterface;
use Hryvinskyi\CookieConsent\Model\Config\GateSettingsInterface;
use Hryvinskyi\CookieConsent\Model\Gate\SkipPathMatcherInterface;
use Hryvinskyi\CookieConsent\Model\Gate\StoreSkipPathsInterface;

/**
 * Names the third-party hosts of scripts and frames that loaded on a page while nothing of the store holds them
 * back
 *
 * A host is third-party when it is not the host of the store's base address. It is held back when the store holds
 * back scripts and embeds at all, the page is not one of its never-block pages, and an active blocking rule of the
 * store matches the address, as a script's rule for a script and an embed's for a frame. A store whose rules cannot
 * be read holds nothing back.
 *
 * @phpstan-import-type CheckObservation from CheckRun
 */
class UncoveredHosts
{
    /**
     * @param StoreRuleSetInterface $ruleSets
     * @param GateSettingsInterface $gateSettings
     * @param StoreSkipPathsInterface $skipPaths
     * @param SkipPathMatcherInterface $skipPathMatcher
     * @param StorefrontInterface $storefront
     * @param AddressParts $addresses
     */
    public function __construct(
        private readonly StoreRuleSetInterface $ruleSets,
        private readonly GateSettingsInterface $gateSettings,
        private readonly StoreSkipPathsInterface $skipPaths,
        private readonly SkipPathMatcherInterface $skipPathMatcher,
        private readonly StorefrontInterface $storefront,
        private readonly AddressParts $addresses
    ) {
    }

    /**
     * The distinct hosts nothing held back, across the reports
     *
     * @param int $storeId
     * @param list<CheckObservation> $reports
     * @return list<string>
     */
    public function across(int $storeId, array $reports): array
    {
        $ownHost = $this->addresses->host($this->storefront->secureBase($storeId));
        $ruleSet = $this->ruleSet($storeId);
        $skipped = $this->skipPaths->forStore($storeId);
        $hosts = [];
        foreach ($reports as $report) {
            $holds = $ruleSet !== null && !$this->skipPathMatcher->matches($report['page'], $skipped);
            foreach ($report['scripts'] as $address) {
                if (!$holds || $ruleSet->forScript($address) === null) {
                    $hosts[] = $this->addresses->host($address);
                }
            }
            foreach ($report['frames'] as $address) {
                if (!$holds || $ruleSet->forEmbed($address) === null) {
                    $hosts[] = $this->addresses->host($address);
                }
            }
        }
        $hosts = array_filter(
            array_unique($hosts),
            static fn (string $host): bool => $host !== '' && $host !== $ownHost
        );

        return array_values($hosts);
    }

    /**
     * The store's rule set; null when the store holds nothing back
     *
     * @param int $storeId
     * @return RuleSetInterface|null
     */
    private function ruleSet(int $storeId): ?RuleSetInterface
    {
        if (!$this->gateSettings->holdsBack($storeId)) {
            return null;
        }
        try {
            return $this->ruleSets->forStore($storeId);
        } catch (PolicyUnavailableException) {
            return null;
        }
    }
}
