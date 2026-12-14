<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Policy;

use Hryvinskyi\CookieConsent\Api\Data\ConsentModel;
use Hryvinskyi\CookieConsent\Api\Data\PolicyCategoryInterface;
use Hryvinskyi\CookieConsent\Api\Data\PolicyInterface;
use Hryvinskyi\CookieConsent\Api\Exception\InvalidPolicyException;
use Hryvinskyi\CookieConsent\Api\PolicyCategoryFactoryInterface;
use Hryvinskyi\CookieConsent\Api\PolicyFactoryInterface;

/**
 * A policy's content as plain data, and the policy that plain data holds
 *
 * The shape: `{"model":"opt_in","revision":7,"lifetime":31536000,"categories":[{"code":"necessary",
 * "essential":true,"name":"…","description":"…"}]}`, the categories in display order, and
 * `"granted_before_decision":["statistics"]` only when the policy grants a category before a decision, so a policy
 * without one keeps the content, and the hash, it had before the key existed. It is the policy's section of a
 * snapshot and the body of the cached policy. Data read back is parsed, never cast: anything that is not exactly that
 * shape — a key missing or added, a value of another type, an empty or repeated list of codes — or that does not make
 * a valid policy reads as nothing.
 */
class PolicyFields
{
    private const KEYS = ['categories', 'lifetime', 'model', 'revision'];
    private const GRANTED_KEY = 'granted_before_decision';
    private const CATEGORY_KEYS = ['code', 'description', 'essential', 'name'];

    /**
     * @param PolicyFactoryInterface $policies
     * @param PolicyCategoryFactoryInterface $categories
     */
    public function __construct(
        private readonly PolicyFactoryInterface $policies,
        private readonly PolicyCategoryFactoryInterface $categories
    ) {
    }

    /**
     * The content of a policy, without its hash
     *
     * @param PolicyInterface $policy
     * @return array{model: string, revision: int, lifetime: int,
     *     categories: list<array{code: string, essential: bool, name: string, description: string}>,
     *     granted_before_decision?: non-empty-list<string>}
     */
    public function write(PolicyInterface $policy): array
    {
        $categories = [];
        foreach ($policy->getCategories() as $category) {
            $categories[] = [
                'code' => $category->getCode(),
                'essential' => $category->isEssential(),
                'name' => $category->getName(),
                'description' => $category->getDescription(),
            ];
        }

        $fields = [
            'model' => $policy->getModel()->value,
            'revision' => $policy->getRevision(),
            'lifetime' => $policy->getLifetime(),
            'categories' => $categories,
        ];
        $granted = $policy->getGrantedBeforeDecision();
        if ($granted !== []) {
            $fields[self::GRANTED_KEY] = $granted;
        }

        return $fields;
    }

    /**
     * The policy the data holds, carrying the hash given; null for anything that is not exactly a valid policy
     *
     * @param mixed $data
     * @param string $hash
     * @return PolicyInterface|null
     */
    public function read(mixed $data, string $hash): ?PolicyInterface
    {
        if (!is_array($data)) {
            return null;
        }
        $granted = [];
        if (array_key_exists(self::GRANTED_KEY, $data)) {
            $granted = $this->codes($data[self::GRANTED_KEY]);
            unset($data[self::GRANTED_KEY]);
        }
        if ($granted === null || !$this->hasExactly($data, self::KEYS)) {
            return null;
        }

        $model = is_string($data['model']) ? ConsentModel::tryFrom($data['model']) : null;
        $revision = $data['revision'];
        $lifetime = $data['lifetime'];
        $categoryData = $data['categories'];
        if ($model === null || !is_int($revision) || !is_int($lifetime)
            || !is_array($categoryData) || !array_is_list($categoryData)
        ) {
            return null;
        }

        try {
            $categories = [];
            foreach ($categoryData as $category) {
                $read = $this->category($category);
                if ($read === null) {
                    return null;
                }
                $categories[] = $read;
            }

            $policy = $this->policies->create($model, $revision, $lifetime, $categories, $hash, $granted);
        } catch (InvalidPolicyException) {
            return null;
        }

        return $policy->getGrantedBeforeDecision() === $granted ? $policy : null;
    }

    /**
     * The codes a stored list holds; null for anything but a non-empty list of distinct strings
     *
     * @param mixed $data
     * @return list<string>|null
     */
    private function codes(mixed $data): ?array
    {
        if (!is_array($data) || $data === [] || !array_is_list($data)) {
            return null;
        }
        $codes = [];
        foreach ($data as $code) {
            if (!is_string($code) || in_array($code, $codes, true)) {
                return null;
            }
            $codes[] = $code;
        }

        return $codes;
    }

    /**
     * The category an entry holds; null for an entry that is not exactly one
     *
     * @param mixed $data
     * @return PolicyCategoryInterface|null
     * @throws InvalidPolicyException
     */
    private function category(mixed $data): ?PolicyCategoryInterface
    {
        if (!is_array($data) || !$this->hasExactly($data, self::CATEGORY_KEYS)) {
            return null;
        }
        $code = $data['code'];
        $essential = $data['essential'];
        $name = $data['name'];
        $description = $data['description'];
        if (!is_string($code) || !is_bool($essential) || !is_string($name) || !is_string($description)) {
            return null;
        }

        return $this->categories->create($code, $essential, $name, $description);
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
