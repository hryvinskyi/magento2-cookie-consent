<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Unit\Model\Wizard\Fake;

use Hryvinskyi\CookieConsent\Api\CategoryBatchSaveInterface;
use Hryvinskyi\CookieConsent\Api\Data\CategoryInterface;
use Hryvinskyi\CookieConsent\Api\Data\RevisionCause;
use Hryvinskyi\CookieConsent\Test\Unit\Fake\PolicyRevisionFake;

/**
 * Stores a batch whole into the stored categories, raising the revision once when the offered set changes; or refuses
 * it with the exception it was given, storing nothing. Keeps every batch it was given.
 */
class CategoryBatchSaveFake implements CategoryBatchSaveInterface
{
    /**
     * @var list<list<CategoryInterface>>
     */
    public array $batches = [];

    public function __construct(
        private readonly StoredCategoriesFake $stored,
        private readonly PolicyRevisionFake $revision,
        public ?\Throwable $refusal = null
    ) {
    }

    public function saveAll(array $categories): array
    {
        $this->batches[] = $categories;
        if ($this->refusal !== null) {
            throw $this->refusal;
        }
        $before = $this->offered();
        $this->stored->store($categories);
        if ($this->offered() !== $before) {
            $this->revision->raise(RevisionCause::CategoriesChanged, 'changed');
        }

        return $this->stored->getList();
    }

    /**
     * @return list<string>
     */
    private function offered(): array
    {
        $codes = [];
        foreach ($this->stored->getList() as $category) {
            if ($category->isActive()) {
                $codes[] = $category->getCode();
            }
        }
        sort($codes);

        return $codes;
    }
}
