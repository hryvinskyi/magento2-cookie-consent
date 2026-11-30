<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Unit\Model\Category\Fake;

use Hryvinskyi\CookieConsent\Api\Data\CategoryInterface;
use Hryvinskyi\CookieConsent\Api\Data\RevisionCause;
use Hryvinskyi\CookieConsent\Model\Category\CategoryWriterInterface;

/**
 * Runs a plan as the write path does and records what it would store: the categories in order, the one raise, and
 * whether the write was rolled back
 */
class CategoryWriterFake implements CategoryWriterInterface
{
    /**
     * The codes of the categories each stored write saved, in order
     *
     * @var list<list<string>>
     */
    public array $saved = [];

    /**
     * Each raise a stored write made
     *
     * @var list<array{cause: RevisionCause, detail: string}>
     */
    public array $raises = [];

    /**
     * @var int the number of writes rolled back
     */
    public int $rolledBack = 0;

    /**
     * @var int the number of policy changes announced
     */
    public int $announced = 0;

    public function save(callable $plan): void
    {
        try {
            $write = $plan();
        } catch (\Throwable $e) {
            ++$this->rolledBack;
            throw $e;
        }
        $this->saved[] = array_map(
            static fn (CategoryInterface $category): string => $category->getCode(),
            $write['categories']
        );
        if ($write['cause'] !== null) {
            $this->raises[] = ['cause' => $write['cause'], 'detail' => $write['detail']];
        }
        ++$this->announced;
    }

    public function delete(CategoryInterface $category, ?RevisionCause $cause): void
    {
        throw new \LogicException('The batch never deletes.');
    }
}
