<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Unit\Vector;

use Hryvinskyi\CookieConsent\Api\BlockingRuleDataFactoryInterface;
use Hryvinskyi\CookieConsent\Api\ConsentStateFactoryInterface;
use Hryvinskyi\CookieConsent\Api\Data\BlockingRuleDataInterface;
use Hryvinskyi\CookieConsent\Api\Data\ConsentModel;
use Hryvinskyi\CookieConsent\Api\Data\ConsentStateInterface;
use Hryvinskyi\CookieConsent\Api\Data\DecisionMethod;
use Hryvinskyi\CookieConsent\Api\Data\DeclaredTrackerInterface;
use Hryvinskyi\CookieConsent\Api\Data\PolicyInterface;
use Hryvinskyi\CookieConsent\Api\Data\RuleTarget;
use Hryvinskyi\CookieConsent\Api\Data\StorageKind;
use Hryvinskyi\CookieConsent\Api\DeclaredTrackerFactoryInterface;
use Hryvinskyi\CookieConsent\Api\PolicyCategoryFactoryInterface;
use Hryvinskyi\CookieConsent\Api\PolicyFactoryInterface;
use Hryvinskyi\CookieConsent\Api\RulePatternFactoryInterface;
use Hryvinskyi\CookieConsent\Api\TrackerPatternFactoryInterface;
use Hryvinskyi\CookieConsent\Model\Rule\RuleEntryFactoryInterface;

/**
 * Reads the shared test vectors under Test/_vectors, which the storefront script's tests run as well
 *
 * Every accessor checks the shape it expects and fails loudly, so a vector written for the other language
 * in a shape this one does not read breaks the run instead of being skipped.
 */
class Vectors
{
    /**
     * @param string $name file name without extension
     * @return array<mixed>
     */
    public static function load(string $name): array
    {
        $path = dirname(__DIR__, 2) . '/_vectors/' . $name . '.json';
        $json = file_get_contents($path);
        if ($json === false) {
            throw new \RuntimeException('Cannot read ' . $path);
        }

        return self::map(json_decode($json, true, 64, JSON_THROW_ON_ERROR), $name);
    }

    /**
     * @param mixed $value
     * @param string $what
     * @return array<mixed>
     */
    public static function map(mixed $value, string $what): array
    {
        if (!is_array($value)) {
            throw new \UnexpectedValueException($what . ' is not an object or a list');
        }

        return $value;
    }

    /**
     * @param array<mixed> $data
     * @param string $key
     * @return list<array<mixed>>
     */
    public static function records(array $data, string $key): array
    {
        $records = [];
        foreach (self::map($data[$key] ?? null, $key) as $index => $record) {
            $records[] = self::map($record, $key . '[' . $index . ']');
        }

        return $records;
    }

    /**
     * @param array<mixed> $data
     * @param string $key
     * @return string
     */
    public static function string(array $data, string $key): string
    {
        $value = $data[$key] ?? null;
        if (!is_string($value)) {
            throw new \UnexpectedValueException($key . ' is not a string');
        }

        return $value;
    }

    /**
     * @param array<mixed> $data
     * @param string $key
     * @return int
     */
    public static function int(array $data, string $key): int
    {
        $value = $data[$key] ?? null;
        if (!is_int($value)) {
            throw new \UnexpectedValueException($key . ' is not an integer');
        }

        return $value;
    }

    /**
     * @param array<mixed> $data
     * @param string $key
     * @return bool
     */
    public static function bool(array $data, string $key): bool
    {
        $value = $data[$key] ?? null;
        if (!is_bool($value)) {
            throw new \UnexpectedValueException($key . ' is not a boolean');
        }

        return $value;
    }

    /**
     * @param array<mixed> $data
     * @param string $key
     * @return list<string>
     */
    public static function strings(array $data, string $key): array
    {
        $strings = [];
        foreach (self::map($data[$key] ?? null, $key) as $value) {
            if (!is_string($value)) {
                throw new \UnexpectedValueException($key . ' holds something other than strings');
            }
            $strings[] = $value;
        }

        return $strings;
    }

    /**
     * A key that must be present and hold a string or null
     *
     * @param array<mixed> $data
     * @param string $key
     * @return string|null
     */
    public static function stringOrNull(array $data, string $key): ?string
    {
        if (!array_key_exists($key, $data)) {
            throw new \UnexpectedValueException($key . ' is missing');
        }

        return $data[$key] === null ? null : self::string($data, $key);
    }

    /**
     * A key that must be present and hold an object or null
     *
     * @param array<mixed> $data
     * @param string $key
     * @return array<mixed>|null
     */
    public static function mapOrNull(array $data, string $key): ?array
    {
        if (!array_key_exists($key, $data)) {
            throw new \UnexpectedValueException($key . ' is missing');
        }

        return $data[$key] === null ? null : self::map($data[$key], $key);
    }

    /**
     * The declared trackers of a resolution case: pattern, kind, category
     *
     * @param array<mixed> $case
     * @param TrackerPatternFactoryInterface $patterns
     * @param DeclaredTrackerFactoryInterface $trackers
     * @return list<DeclaredTrackerInterface>
     */
    public static function declared(
        array $case,
        TrackerPatternFactoryInterface $patterns,
        DeclaredTrackerFactoryInterface $trackers
    ): array {
        $declared = [];
        foreach (self::records($case, 'declared') as $entry) {
            $declared[] = $trackers->create(
                $patterns->create(self::string($entry, 'pattern')),
                StorageKind::from(self::string($entry, 'kind')),
                self::string($entry, 'category')
            );
        }

        return $declared;
    }

    /**
     * The blocking rules of a rule case: target, pattern, category, label
     *
     * @param array<mixed> $case
     * @param RulePatternFactoryInterface $patterns
     * @param BlockingRuleDataFactoryInterface $rules
     * @return list<BlockingRuleDataInterface>
     */
    public static function rules(
        array $case,
        RulePatternFactoryInterface $patterns,
        BlockingRuleDataFactoryInterface $rules
    ): array {
        $built = [];
        foreach (self::records($case, 'rules') as $entry) {
            $built[] = $rules->create(
                $patterns->create(RuleTarget::from(self::string($entry, 'target')), self::string($entry, 'pattern')),
                self::string($entry, 'category'),
                self::string($entry, 'label')
            );
        }

        return $built;
    }

    /**
     * The rule set entries of a rule case: target, pattern, category, label, and the stored rule's `id` when the
     * entry has one — an entry without it is a contributed rule
     *
     * @param array<mixed> $case
     * @param RulePatternFactoryInterface $patterns
     * @param RuleEntryFactoryInterface $entries
     * @return list<BlockingRuleDataInterface>
     */
    public static function ruleEntries(
        array $case,
        RulePatternFactoryInterface $patterns,
        RuleEntryFactoryInterface $entries
    ): array {
        $built = [];
        foreach (self::records($case, 'rules') as $entry) {
            $built[] = $entries->create(
                $patterns->create(RuleTarget::from(self::string($entry, 'target')), self::string($entry, 'pattern')),
                self::string($entry, 'category'),
                self::string($entry, 'label'),
                self::ruleId($entry),
                true,
                '',
                ''
            );
        }

        return $built;
    }

    /**
     * The stored rule's id a rule entry or an expected match names; null when it names none
     *
     * Absent and `null` both mean none: the cases written before ids were added name none.
     *
     * @param array<mixed> $data
     * @return int|null
     */
    public static function ruleId(array $data): ?int
    {
        $id = $data['id'] ?? null;
        if ($id !== null && !is_int($id)) {
            throw new \UnexpectedValueException('A rule id is a whole number or null.');
        }

        return $id;
    }

    /**
     * A policy from the vectors' policy shape: model, revision, lifetime, categories of code and essential flag
     *
     * @param array<mixed> $policy
     * @param PolicyFactoryInterface $policies
     * @param PolicyCategoryFactoryInterface $categories
     * @return PolicyInterface
     */
    public static function policy(
        array $policy,
        PolicyFactoryInterface $policies,
        PolicyCategoryFactoryInterface $categories
    ): PolicyInterface {
        $built = [];
        foreach (self::records($policy, 'categories') as $category) {
            $code = self::string($category, 'code');
            $built[] = $categories->create($code, self::bool($category, 'essential'), $code, '');
        }

        return $policies->create(
            ConsentModel::from(self::string($policy, 'model')),
            self::int($policy, 'revision'),
            self::int($policy, 'lifetime'),
            $built,
            '',
            array_key_exists('grantedBeforeDecision', $policy) ? self::strings($policy, 'grantedBeforeDecision') : []
        );
    }

    /**
     * A decided consent state from the vectors' state shape: id, revision, decidedAt, method, codes
     *
     * @param array<mixed> $state
     * @param ConsentStateFactoryInterface $states
     * @return ConsentStateInterface
     */
    public static function state(array $state, ConsentStateFactoryInterface $states): ConsentStateInterface
    {
        return $states->decided(
            self::string($state, 'id'),
            self::int($state, 'revision'),
            self::int($state, 'decidedAt'),
            DecisionMethod::from(self::string($state, 'method')),
            self::strings($state, 'codes')
        );
    }
}
