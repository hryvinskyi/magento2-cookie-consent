<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Declaration;

use Hryvinskyi\CookieConsent\Api\Data\DeclarationCategoryInterface;
use Hryvinskyi\CookieConsent\Api\Data\DeclarationDataInterface;
use Hryvinskyi\CookieConsent\Api\Exception\InvalidPolicyException;

/**
 * Writes a declaration as the JSON document the cache keeps, and reads one back
 *
 * The document, version 1: `{"v":1,"categories":[{"code":"necessary","essential":true,"name":"…",
 * "description":"…","trackers":[…]}]}`, the categories and their trackers in display order, each tracker as
 * TrackerFields spells it. What comes back from a cache is parsed, never cast: a document that is not exactly
 * that shape — another version, a key missing or added, a value of another type — or that does not make a valid
 * declaration reads as nothing, and the caller builds the declaration again.
 */
class DeclarationDocument
{
    public const VERSION = 1;

    private const VERSION_KEY = 'v';
    private const CATEGORIES_KEY = 'categories';
    private const KEYS = [self::CATEGORIES_KEY, self::VERSION_KEY];
    private const CATEGORY_KEYS = ['code', 'description', 'essential', 'name', 'trackers'];

    /** Deep enough for a tracker's fields, and no deeper */
    private const DEPTH = 6;

    /**
     * @param TrackerFields $trackerFields
     * @param DeclarationCategoryFactoryInterface $categories
     * @param DeclarationDataFactoryInterface $declarations
     */
    public function __construct(
        private readonly TrackerFields $trackerFields,
        private readonly DeclarationCategoryFactoryInterface $categories,
        private readonly DeclarationDataFactoryInterface $declarations
    ) {
    }

    /**
     * The document of a declaration; null when its text cannot be written as JSON (it is not UTF-8)
     *
     * @param DeclarationDataInterface $declaration
     * @return string|null
     */
    public function write(DeclarationDataInterface $declaration): ?string
    {
        $categories = [];
        foreach ($declaration->getCategories() as $category) {
            $trackers = [];
            foreach ($category->getTrackers() as $tracker) {
                $trackers[] = $this->trackerFields->write($tracker);
            }
            $categories[] = [
                'code' => $category->getCode(),
                'essential' => $category->isEssential(),
                'name' => $category->getName(),
                'description' => $category->getDescription(),
                'trackers' => $trackers,
            ];
        }

        try {
            return json_encode(
                [self::VERSION_KEY => self::VERSION, self::CATEGORIES_KEY => $categories],
                JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE
            );
        } catch (\JsonException) {
            return null;
        }
    }

    /**
     * The declaration a document holds; null for anything that is not exactly a current document
     *
     * @param string $document
     * @return DeclarationDataInterface|null
     */
    public function read(string $document): ?DeclarationDataInterface
    {
        try {
            $data = json_decode($document, true, self::DEPTH, JSON_THROW_ON_ERROR);
        } catch (\JsonException) {
            return null;
        }
        if (!is_array($data) || !$this->hasExactly($data, self::KEYS)
            || $data[self::VERSION_KEY] !== self::VERSION
            || !is_array($data[self::CATEGORIES_KEY]) || !array_is_list($data[self::CATEGORIES_KEY])
        ) {
            return null;
        }

        try {
            $categories = [];
            foreach ($data[self::CATEGORIES_KEY] as $categoryData) {
                $category = $this->category($categoryData);
                if ($category === null) {
                    return null;
                }
                $categories[] = $category;
            }

            return $this->declarations->create($categories);
        } catch (InvalidPolicyException) {
            return null;
        }
    }

    /**
     * The category an entry holds; null for an entry that is not exactly one
     *
     * @param mixed $data
     * @return DeclarationCategoryInterface|null
     * @throws InvalidPolicyException
     */
    private function category(mixed $data): ?DeclarationCategoryInterface
    {
        if (!is_array($data) || !$this->hasExactly($data, self::CATEGORY_KEYS)) {
            return null;
        }
        $code = $data['code'];
        $essential = $data['essential'];
        $name = $data['name'];
        $description = $data['description'];
        $trackerData = $data['trackers'];
        if (!is_string($code) || !is_bool($essential) || !is_string($name) || !is_string($description)
            || !is_array($trackerData) || !array_is_list($trackerData)
        ) {
            return null;
        }

        $trackers = [];
        foreach ($trackerData as $entry) {
            $tracker = $this->trackerFields->read($entry);
            if ($tracker === null) {
                return null;
            }
            $trackers[] = $tracker;
        }

        return $this->categories->create($code, $essential, $name, $description, $trackers);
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
