<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Runtime;

use Hryvinskyi\CookieConsent\Api\Data\BlockingRuleDataInterface;
use Hryvinskyi\CookieConsent\Api\Data\RuleTarget;
use Hryvinskyi\CookieConsent\Api\RuntimePartInterface;
use Hryvinskyi\CookieConsent\Api\StoreRuleSetInterface;
use Hryvinskyi\CookieConsent\Model\Config\GateSettingsInterface as HoldBackSettingsInterface;
use Hryvinskyi\CookieConsent\Model\Gate\StoreSkipPathsInterface;
use Hryvinskyi\CookieConsent\Model\Html\GateSettingsInterface;

/**
 * The script guard: the part that holds back the scripts and frames a page creates in the browser, by the same
 * blocking rules the server applies to the page it sends
 *
 * On the page when the store holds scripts and embeds back, the store's setting for created scripts is on and the
 * store has a rule for a script address or a frame address: inline-text rules are not sent, because the guard
 * judges no text a script creates. Its slice holds, under `rules`, those rules in the order the store's rule set is
 * built from — target, pattern, category code, the label in the store's wording and, for a rule the merchant
 * stored, its id under `id` (a contributed rule has none), so the browser can say which rule held something back —
 * which is the order the storefront's rule set breaks ties by; and, under `skip`, the store's never-block pages as
 * absolute paths, on which the guard holds nothing back. It needs the `rule` library, whose rule set it builds from
 * the slice, so with the guard off the library is off too. The rules come from the store's cached rule set, so a
 * warm page costs no query; when they cannot be read, asking whether the part is active throws, and the part is
 * left off the page.
 *
 * Whatever this part does, markup the page held back by hand stays held back: the gates part opens it, and only
 * for an allowed category.
 */
class ScriptGuardPart implements RuntimePartInterface
{
    public const CODE = 'guard-script';
    public const FILE_ID = 'Hryvinskyi_CookieConsent::js/runtime/guard-script.js';

    /**
     * @param StoreRuleSetInterface $rules
     * @param GateSettingsInterface $settings
     * @param HoldBackSettingsInterface $holdBack
     * @param StoreSkipPathsInterface $skipPaths
     */
    public function __construct(
        private readonly StoreRuleSetInterface $rules,
        private readonly GateSettingsInterface $settings,
        private readonly HoldBackSettingsInterface $holdBack,
        private readonly StoreSkipPathsInterface $skipPaths
    ) {
    }

    /**
     * @inheritDoc
     */
    public function getCode(): string
    {
        return self::CODE;
    }

    /**
     * @inheritDoc
     */
    public function getFileId(): string
    {
        return self::FILE_ID;
    }

    /**
     * Whether the part is on the store's pages
     *
     * It is when the store holds scripts back, the setting for created scripts is on and the store has a rule for a
     * script or a frame address.
     *
     * @param int $storeId
     * @return bool
     * @throws \Hryvinskyi\CookieConsent\Api\Exception\PolicyUnavailableException
     */
    public function isActive(int $storeId): bool
    {
        return $this->holdBack->holdsBack($storeId)
            && $this->settings->guardsCreatedScripts($storeId)
            && $this->guarded($storeId) !== [];
    }

    /**
     * The store's rules for script and frame addresses, each as the part reads it, and its never-block pages
     *
     * @param int $storeId
     * @return array{
     *     rules: list<array{target: string, pattern: string, category: string, label: string, id?: int}>,
     *     skip: list<string>
     * }
     * @throws \Hryvinskyi\CookieConsent\Api\Exception\PolicyUnavailableException
     * @throws \LogicException the store cannot be resolved
     */
    public function config(int $storeId): array
    {
        $rules = [];
        foreach ($this->guarded($storeId) as $rule) {
            $entry = [
                'target' => $rule->getPattern()->getTarget()->value,
                'pattern' => $rule->getPattern()->getValue(),
                'category' => $rule->getCategoryCode(),
                'label' => $rule->getLabel(),
            ];
            $ruleId = $rule->getRuleId();
            if ($ruleId !== null) {
                $entry['id'] = $ruleId;
            }
            $rules[] = $entry;
        }

        return ['rules' => $rules, 'skip' => $this->skipPaths->forStore($storeId)];
    }

    /**
     * The store's rules the guard judges by, in the rule set's order
     *
     * @param int $storeId
     * @return list<BlockingRuleDataInterface>
     * @throws \Hryvinskyi\CookieConsent\Api\Exception\PolicyUnavailableException
     */
    private function guarded(int $storeId): array
    {
        return array_values(array_filter(
            $this->rules->rulesForStore($storeId),
            static fn (BlockingRuleDataInterface $rule): bool => in_array(
                $rule->getPattern()->getTarget(),
                [RuleTarget::ScriptSrc, RuleTarget::EmbedSrc],
                true
            )
        ));
    }
}
