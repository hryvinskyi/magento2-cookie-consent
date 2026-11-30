<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Admin\Records;

use Hryvinskyi\CookieConsent\Api\CategoryRepositoryInterface;
use Magento\Framework\Data\OptionSourceInterface;

/**
 * The names a list of records gives the categories a record allowed, in the admin's language
 *
 * A row of the list names the categories its record granted beyond the essential one, so an own choice reads
 * "Preferences, Statistics". The names are today's, as the category list words them for the admin; a record's own
 * snapshot, with the names that store view showed, is what its drawer reads. A code no category holds any more is
 * shown as the code. Read once per request.
 */
class CategoryNames
{
    /**
     * @var array{names: array<string, string>, essential: array<string, true>}|null
     */
    private ?array $read = null;

    /**
     * @param CategoryRepositoryInterface $categories
     * @param OptionSourceInterface $categoryNames the categories as options, the code as the value
     */
    public function __construct(
        private readonly CategoryRepositoryInterface $categories,
        private readonly OptionSourceInterface $categoryNames
    ) {
    }

    /**
     * The names of the granted categories that are not essential, in the order the record was given them
     *
     * @param list<string> $codes
     * @return list<string>
     */
    public function allowed(array $codes): array
    {
        $read = $this->read();
        $names = [];
        foreach ($codes as $code) {
            if (!isset($read['essential'][$code])) {
                $names[] = $read['names'][$code] ?? $code;
            }
        }

        return $names;
    }

    /**
     * Every category's name by code, and the codes of the essential ones
     *
     * @return array{names: array<string, string>, essential: array<string, true>}
     */
    private function read(): array
    {
        if ($this->read !== null) {
            return $this->read;
        }
        $essential = [];
        foreach ($this->categories->getList() as $category) {
            if ($category->isEssential()) {
                $essential[$category->getCode()] = true;
            }
        }
        $names = [];
        foreach ($this->categoryNames->toOptionArray() as $option) {
            if (!is_array($option)) {
                continue;
            }
            $code = $option['value'] ?? null;
            $label = $option['label'] ?? null;
            if (is_string($code) && (is_string($label) || $label instanceof \Stringable) && (string) $label !== '') {
                $names[$code] = (string) $label;
            }
        }

        return $this->read = ['names' => $names, 'essential' => $essential];
    }
}
