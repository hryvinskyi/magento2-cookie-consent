<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Rule;

use Hryvinskyi\CookieConsent\Api\Data\BlockingRuleDataInterface;
use Hryvinskyi\CookieConsent\Api\Data\RuleTarget;
use Hryvinskyi\CookieConsent\Api\Exception\InvalidPatternException;
use Hryvinskyi\CookieConsent\Api\RulePatternFactoryInterface;

/**
 * Writes a store's blocking rules as the small JSON document the cache keeps, and reads one back
 *
 * The document, version 2: `{"v":2,"rules":[{"target":"embed_src","pattern":"video.example.com/embed",
 * "category":"marketing","label":"Example videos","rule":7,"placeholder":true,"title":"Example video",
 * "provider":"Example Video"}]}`, the rules in the order the rule set is built from and their labels and titles
 * already in the store's wording; `rule` is null for a contributed rule. What comes back from a cache is parsed,
 * never cast: a document that is not exactly that shape — another version, a key missing or added, a value of
 * another type, a target that is not one, a rule id that is not positive — or a rule whose pattern or category code
 * its grammar refuses reads as nothing, and the caller builds the rules again.
 */
class RuleSetDocument
{
    public const VERSION = 2;

    private const VERSION_KEY = 'v';
    private const RULES_KEY = 'rules';
    private const KEYS = [self::RULES_KEY, self::VERSION_KEY];
    private const RULE_KEYS = ['category', 'label', 'pattern', 'placeholder', 'provider', 'rule', 'target', 'title'];

    /** The document, its list of rules, each rule and its scalar fields: deep enough, and no deeper */
    private const DEPTH = 4;

    /**
     * @param RulePatternFactoryInterface $patterns
     * @param RuleEntryFactoryInterface $rules
     */
    public function __construct(
        private readonly RulePatternFactoryInterface $patterns,
        private readonly RuleEntryFactoryInterface $rules
    ) {
    }

    /**
     * The document of the rules; null when their text cannot be written as JSON (it is not UTF-8)
     *
     * @param list<BlockingRuleDataInterface> $rules
     * @return string|null
     */
    public function write(array $rules): ?string
    {
        $entries = [];
        foreach ($rules as $rule) {
            $entries[] = [
                'target' => $rule->getPattern()->getTarget()->value,
                'pattern' => $rule->getPattern()->getValue(),
                'category' => $rule->getCategoryCode(),
                'label' => $rule->getLabel(),
                'rule' => $rule->getRuleId(),
                'placeholder' => $rule->hasPlaceholder(),
                'title' => $rule->getPlaceholderTitle(),
                'provider' => $rule->getProvider(),
            ];
        }

        try {
            return json_encode(
                [self::VERSION_KEY => self::VERSION, self::RULES_KEY => $entries],
                JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE
            );
        } catch (\JsonException) {
            return null;
        }
    }

    /**
     * The rules a document holds; null for anything that is not exactly a current document
     *
     * @param string $document
     * @return list<BlockingRuleDataInterface>|null
     */
    public function read(string $document): ?array
    {
        try {
            $data = json_decode($document, true, self::DEPTH, JSON_THROW_ON_ERROR);
        } catch (\JsonException) {
            return null;
        }
        if (!is_array($data)
            || !$this->hasExactly($data, self::KEYS)
            || $data[self::VERSION_KEY] !== self::VERSION
            || !is_array($data[self::RULES_KEY])
            || !array_is_list($data[self::RULES_KEY])
        ) {
            return null;
        }

        $rules = [];
        foreach ($data[self::RULES_KEY] as $entry) {
            $rule = $this->rule($entry);
            if ($rule === null) {
                return null;
            }
            $rules[] = $rule;
        }

        return $rules;
    }

    /**
     * The rule an entry holds; null for an entry that is not exactly a valid one
     *
     * @param mixed $entry
     * @return BlockingRuleDataInterface|null
     */
    private function rule(mixed $entry): ?BlockingRuleDataInterface
    {
        if (!is_array($entry) || !$this->hasExactly($entry, self::RULE_KEYS)) {
            return null;
        }
        $target = is_string($entry['target']) ? RuleTarget::tryFrom($entry['target']) : null;
        $pattern = $entry['pattern'];
        $category = $entry['category'];
        $label = $entry['label'];
        $ruleId = $entry['rule'];
        $placeholder = $entry['placeholder'];
        $title = $entry['title'];
        $provider = $entry['provider'];
        if ($target === null
            || !is_string($pattern)
            || !is_string($category)
            || !is_string($label)
            || !($ruleId === null || (is_int($ruleId) && $ruleId > 0))
            || !is_bool($placeholder)
            || !is_string($title)
            || !is_string($provider)
        ) {
            return null;
        }

        try {
            return $this->rules->create(
                $this->patterns->create($target, $pattern),
                $category,
                $label,
                $ruleId,
                $placeholder,
                $title,
                $provider
            );
        } catch (InvalidPatternException) {
            return null;
        }
    }

    /**
     * Whether an array holds exactly these keys, no more and no fewer
     *
     * @param array<mixed> $data
     * @param list<string> $keys sorted
     * @return bool
     */
    private function hasExactly(array $data, array $keys): bool
    {
        $actual = array_map('strval', array_keys($data));
        sort($actual);

        return $actual === $keys;
    }
}
