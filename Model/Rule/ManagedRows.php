<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Rule;

use Hryvinskyi\CookieConsent\Api\Data\RulePatternInterface;
use Hryvinskyi\CookieConsent\Api\Data\RuleTarget;
use Hryvinskyi\CookieConsent\Api\Data\TagManagementInterface;
use Hryvinskyi\CookieConsent\Api\Exception\InvalidPatternException;
use Hryvinskyi\CookieConsent\Api\RulePatternFactoryInterface;

/**
 * Finds the tag management whose hosts a row's addresses cover, through the same pattern matching the HTML gate uses
 */
class ManagedRows implements ManagedRowsInterface
{
    /**
     * @param TagManagementSources $sources
     * @param RulePatternFactoryInterface $patterns
     */
    public function __construct(
        private readonly TagManagementSources $sources,
        private readonly RulePatternFactoryInterface $patterns
    ) {
    }

    /**
     * @inheritDoc
     */
    public function managementFor(array $addresses, int $storeId): ?TagManagementInterface
    {
        $patterns = $this->scriptPatterns($addresses);
        if ($patterns === []) {
            return null;
        }

        foreach ($this->sources->forStore($storeId) as $management) {
            if ($this->coversAny($patterns, $management)) {
                return $management;
            }
        }

        return null;
    }

    /**
     * The addresses read as script address patterns; one that is no such pattern is skipped
     *
     * @param list<string> $addresses
     * @return list<RulePatternInterface>
     */
    private function scriptPatterns(array $addresses): array
    {
        $patterns = [];
        foreach ($addresses as $address) {
            try {
                $patterns[] = $this->patterns->create(RuleTarget::ScriptSrc, $address);
            } catch (InvalidPatternException) {
                continue;
            }
        }

        return $patterns;
    }

    /**
     * Whether one of the patterns matches the root address of one of the management's hosts
     *
     * @param list<RulePatternInterface> $patterns
     * @param TagManagementInterface $management
     * @return bool
     */
    private function coversAny(array $patterns, TagManagementInterface $management): bool
    {
        foreach ($management->getHosts() as $host) {
            foreach ($patterns as $pattern) {
                if ($pattern->matches('https://' . $host . '/')) {
                    return true;
                }
            }
        }

        return false;
    }
}
