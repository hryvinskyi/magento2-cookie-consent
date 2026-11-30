<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Text;

use Hryvinskyi\CookieConsent\Api\Data\StoreCoverageInterface;

/**
 * How many texts one store view shows in another language: positive counts only, by part
 */
class StoreCoverage implements StoreCoverageInterface
{
    /**
     * @var array<string, int>
     */
    private readonly array $missingByPart;

    /**
     * @param int $storeId
     * @param string $locale
     * @param array<string,int> $missingByPart each part's code to its count; parts counted zero are left out
     * @throws \InvalidArgumentException a negative count
     */
    public function __construct(
        private readonly int $storeId,
        private readonly string $locale,
        array $missingByPart
    ) {
        foreach ($missingByPart as $count) {
            if ($count < 0) {
                throw new \InvalidArgumentException('A count of texts is never negative.');
            }
        }
        $this->missingByPart = array_filter($missingByPart, static fn (int $count): bool => $count > 0);
    }

    /**
     * @inheritDoc
     */
    public function getStoreId(): int
    {
        return $this->storeId;
    }

    /**
     * @inheritDoc
     */
    public function getLocale(): string
    {
        return $this->locale;
    }

    /**
     * @inheritDoc
     */
    public function getMissingByPart(): array
    {
        return $this->missingByPart;
    }

    /**
     * @inheritDoc
     */
    public function getMissing(): int
    {
        return array_sum($this->missingByPart);
    }
}
