<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Snapshot\Section;

use Hryvinskyi\CookieConsent\Api\SnapshotSectionInterface;
use Hryvinskyi\CookieConsent\Model\Declaration\DeclarationBuilderInterface;
use Hryvinskyi\CookieConsent\Model\Declaration\TrackerFields;

/**
 * The declaration's section of a snapshot: the active categories in display order, each with its trackers
 *
 * `{"categories":[{"code":"necessary","trackers":[{"pattern":"…","kind":"cookie","provider":"…",
 * "providerUrl":"…","purpose":"…","retention":"…"}]}]}` — lists only, and every map holds fixed keys, so the
 * section never holds a map that could be empty. A category's name and description are not repeated here: the
 * policy's section holds them. Built by the uncached builder, so a tracker added, removed, moved to another
 * category or worded otherwise changes the snapshot, and with it the policy hash. A declaration that cannot be
 * built throws its own exception, and the snapshot is unavailable with it as the cause.
 */
class DeclarationSection implements SnapshotSectionInterface
{
    public const CODE = 'declaration';

    /**
     * @param DeclarationBuilderInterface $builder
     * @param TrackerFields $trackerFields
     */
    public function __construct(
        private readonly DeclarationBuilderInterface $builder,
        private readonly TrackerFields $trackerFields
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
     *
     * @return array{categories: list<array{code: string, trackers: list<array<string, string>>}>}
     */
    public function build(int $storeId): array
    {
        $categories = [];
        foreach ($this->builder->build($storeId)->getCategories() as $category) {
            $trackers = [];
            foreach ($category->getTrackers() as $tracker) {
                $trackers[] = $this->trackerFields->write($tracker);
            }
            $categories[] = ['code' => $category->getCode(), 'trackers' => $trackers];
        }

        return ['categories' => $categories];
    }
}
