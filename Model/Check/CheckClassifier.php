<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Check;

use Hryvinskyi\CookieConsent\Api\Data\StorageKind;
use Hryvinskyi\CookieConsent\Api\Exception\PolicyUnavailableException;
use Hryvinskyi\CookieConsent\Api\StorefrontPolicyInterface;
use Hryvinskyi\CookieConsent\Model\Cookie\ConsentCookieNamesInterface;
use Hryvinskyi\CookieConsent\Model\Tracker\DeclaredMatcherInterface;

/**
 * Classifies names with the declared-tracker matcher and the essential category and the categories granted before
 * a decision of the store's policy
 *
 * The policy's codes are read once per store and kept for the life of the object. A store whose policy cannot be
 * built has no essential category and grants nothing before a decision, so only the consent cookies are necessary
 * there: a check of such a store reports more names as optional rather than fewer.
 */
class CheckClassifier implements CheckClassifierInterface
{
    /** @var array<int, array{essential: string, granted: list<string>}> */
    private array $policyCodes = [];

    /**
     * @param DeclaredMatcherInterface $declared
     * @param StorefrontPolicyInterface $policies
     * @param ConsentCookieNamesInterface $cookieNames
     */
    public function __construct(
        private readonly DeclaredMatcherInterface $declared,
        private readonly StorefrontPolicyInterface $policies,
        private readonly ConsentCookieNamesInterface $cookieNames
    ) {
    }

    /**
     * @inheritDoc
     */
    public function classify(int $storeId, string $name, StorageKind $kind): NameClass
    {
        if (str_starts_with($name, self::OWN_PREFIX)) {
            return NameClass::Own;
        }
        if ($kind === StorageKind::Cookie && in_array($name, $this->consentCookies(), true)) {
            return NameClass::Necessary;
        }
        $tracker = $this->declared->matcher()->match($name, $kind);
        if ($tracker === null) {
            return NameClass::Undeclared;
        }

        $codes = $this->policyCodes($storeId);
        $category = $tracker->getCategoryCode();
        if ($category === $codes['essential']) {
            return NameClass::Necessary;
        }

        return in_array($category, $codes['granted'], true) ? NameClass::GrantedBeforeDecision : NameClass::Optional;
    }

    /**
     * The module's consent cookies: the configured one, its test variant and the test marker
     *
     * @return list<string>
     */
    private function consentCookies(): array
    {
        return [$this->cookieNames->configured(), $this->cookieNames->testVariant(), $this->cookieNames->marker()];
    }

    /**
     * The code of the store's essential category and the codes it grants before a decision; empty when the store's
     * policy cannot be built
     *
     * @param int $storeId
     * @return array{essential: string, granted: list<string>}
     */
    private function policyCodes(int $storeId): array
    {
        if (!isset($this->policyCodes[$storeId])) {
            try {
                $policy = $this->policies->forStore($storeId);
                $this->policyCodes[$storeId] = [
                    'essential' => $policy->getEssentialCode(),
                    'granted' => $policy->getGrantedBeforeDecision(),
                ];
            } catch (PolicyUnavailableException) {
                $this->policyCodes[$storeId] = ['essential' => '', 'granted' => []];
            }
        }

        return $this->policyCodes[$storeId];
    }
}
