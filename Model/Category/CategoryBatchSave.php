<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Category;

use Hryvinskyi\CookieConsent\Api\CategoryBatchSaveInterface;
use Hryvinskyi\CookieConsent\Api\CategoryRepositoryInterface;
use Hryvinskyi\CookieConsent\Api\Data\CategoryInterface;
use Hryvinskyi\CookieConsent\Api\Data\RevisionCause;
use Hryvinskyi\CookieConsent\Api\Exception\CategoryBatchException;
use Hryvinskyi\CookieConsent\Api\Exception\CategoryRuleException;
use Hryvinskyi\CookieConsent\Api\Exception\CategoryRuleReason;
use Magento\Framework\Exception\CouldNotSaveException;

/**
 * Saves several categories through the shared write path, judged and raised by the state the whole save leaves
 *
 * Inside the write's transaction the stored categories are read again under a row lock, so the rules and the
 * decision to raise see what is stored at that moment and nothing can change it before the commit. Two saves at
 * the same moment therefore run one after the other, and the second sees the first one's result: the same save sent
 * twice raises once. The rules check the categories in the order given; the first refusal refuses the save.
 */
class CategoryBatchSave implements CategoryBatchSaveInterface
{
    /**
     * @param CategoryWriterInterface $writer
     * @param CategoryLockInterface $lock
     * @param CategoryRules $rules
     * @param StoreIdsInterface $storeIds
     * @param CategoryRepositoryInterface $repository
     */
    public function __construct(
        private readonly CategoryWriterInterface $writer,
        private readonly CategoryLockInterface $lock,
        private readonly CategoryRules $rules,
        private readonly StoreIdsInterface $storeIds,
        private readonly CategoryRepositoryInterface $repository
    ) {
    }

    /**
     * @inheritDoc
     */
    public function saveAll(array $categories): array
    {
        $this->assertUniqueCodes($categories);
        if ($categories !== []) {
            $this->writer->save(fn (): array => $this->plan($categories));
        }

        return $this->repository->getList();
    }

    /**
     * What to write and the raise it causes, decided on the stored categories read under the lock
     *
     * @param list<CategoryInterface> $categories
     * @return array{categories:list<CategoryInterface>,cause:RevisionCause|null,detail:string}
     * @throws CategoryBatchException
     * @throws CouldNotSaveException a category given with an id is no longer stored
     */
    private function plan(array $categories): array
    {
        $storedById = [];
        $storedCodes = [];
        $activeAfter = [];
        foreach ($this->lock->lockStored() as $stored) {
            $id = $stored->getId();
            $storedCodes[$stored->getCode()] = true;
            if ($id !== null) {
                $storedById[$id] = $stored;
                $activeAfter[$id] = $stored->isActive();
            }
        }

        $writes = [];
        $newActive = 0;
        foreach ($categories as $category) {
            $stored = $this->storedFor($category, $storedById);
            $writes[] = [$stored, $category];
            $storedId = $stored?->getId();
            if ($storedId === null) {
                $newActive += $category->isActive() ? 1 : 0;
                continue;
            }
            $activeAfter[$storedId] = $category->isActive();
        }

        $this->assertSavable($writes, $storedCodes, count(array_filter($activeAfter)) + $newActive);
        $raise = $this->rules->batchRevisionCause($writes);

        return [
            'categories' => $categories,
            'cause' => $raise['cause'] ?? null,
            'detail' => $raise['detail'] ?? '',
        ];
    }

    /**
     * The stored row of a category given with an id; null for a new one
     *
     * @param CategoryInterface $category
     * @param array<int,CategoryInterface> $storedById
     * @return CategoryInterface|null
     * @throws CouldNotSaveException the id is no longer stored
     */
    private function storedFor(CategoryInterface $category, array $storedById): ?CategoryInterface
    {
        $id = $category->getId();
        if ($id === null) {
            return null;
        }

        return $storedById[$id] ?? throw new CouldNotSaveException(
            __('The cookie category "%1" could not be saved: it no longer exists.', $category->getCode())
        );
    }

    /**
     * Ask the rules about every category, against the state the whole save leaves
     *
     * @param list<array{0:CategoryInterface|null,1:CategoryInterface}> $writes
     * @param array<string,true> $storedCodes the codes stored before the save
     * @param int $activeAfter the number of active categories the save leaves
     * @return void
     * @throws CategoryBatchException
     */
    private function assertSavable(array $writes, array $storedCodes, int $activeAfter): void
    {
        $storeIds = $this->storeIds->all();
        foreach ($writes as [$stored, $category]) {
            try {
                $this->rules->assertSavable(
                    $category,
                    $stored,
                    $stored === null && isset($storedCodes[$category->getCode()]),
                    $storeIds,
                    $activeAfter - ($category->isActive() ? 1 : 0)
                );
            } catch (CategoryRuleException $e) {
                throw new CategoryBatchException($category->getCode(), $e->getReason());
            }
        }
    }

    /**
     * Refuse a save that names one code twice, before anything is read or written
     *
     * @param list<CategoryInterface> $categories
     * @return void
     * @throws CategoryBatchException
     */
    private function assertUniqueCodes(array $categories): void
    {
        $seen = [];
        foreach ($categories as $category) {
            $code = $category->getCode();
            if (isset($seen[$code])) {
                throw new CategoryBatchException($code, CategoryRuleReason::CodeTaken);
            }
            $seen[$code] = true;
        }
    }
}
