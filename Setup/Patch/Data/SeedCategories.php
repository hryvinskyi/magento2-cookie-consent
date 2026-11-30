<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Setup\Patch\Data;

use Hryvinskyi\CookieConsent\Model\Category\Category;
use Hryvinskyi\CookieConsent\Model\ResourceModel\Category as CategoryResource;
use Magento\Framework\Setup\ModuleDataSetupInterface;
use Magento\Framework\Setup\Patch\DataPatchInterface;

/**
 * Installs the essential category and the three the module ships beside it
 *
 * Each is inserted in one statement that, when a category with its code exists, only rewrites the code with
 * itself — which changes no column — so applying the patch again changes nothing. The rows are written directly:
 * the repository creates no essential category, which is what keeps exactly one in existence. No text is
 * written: the categories are worded by their phrases, which every store view reads in its own language, and a
 * default text would shadow every translation.
 */
class SeedCategories implements DataPatchInterface
{
    /**
     * The shipped categories: code, essential, sort order, name phrase, description phrase
     *
     * @var list<array{0: string, 1: bool, 2: int, 3: string, 4: string}>
     */
    private const CATEGORIES = [
        [
            'necessary',
            true,
            10,
            'Necessary',
            'These cookies make the store work: they keep your cart, your sign-in and your privacy choices.'
            . ' They cannot be switched off.',
        ],
        [
            'preferences',
            false,
            20,
            'Preferences',
            'These cookies remember choices you make, such as your language or currency,'
            . ' so you do not have to make them again.',
        ],
        [
            'statistics',
            false,
            30,
            'Statistics',
            'These cookies help us understand how the store is used, so that we can improve it.',
        ],
        [
            'marketing',
            false,
            40,
            'Marketing',
            'These cookies are used to show you advertising that matches your interests, here and on other sites,'
            . ' and to measure how it performs.',
        ],
    ];

    /**
     * @param ModuleDataSetupInterface $setup
     */
    public function __construct(private readonly ModuleDataSetupInterface $setup)
    {
    }

    /**
     * @inheritDoc
     */
    public function apply(): self
    {
        $connection = $this->setup->getConnection();
        $table = $this->setup->getTable(CategoryResource::TABLE);
        $columns = [
            Category::CODE,
            Category::IS_ESSENTIAL,
            Category::IS_ACTIVE,
            Category::SORT_ORDER,
            Category::NAME_PHRASE,
            Category::DESCRIPTION_PHRASE,
        ];

        foreach (self::CATEGORIES as [$code, $essential, $sortOrder, $name, $description]) {
            $connection->insertOnDuplicate(
                $table,
                array_combine($columns, [$code, (int) $essential, 1, $sortOrder, $name, $description]),
                [Category::CODE]
            );
        }

        return $this;
    }

    /**
     * @inheritDoc
     */
    public static function getDependencies(): array
    {
        return [];
    }

    /**
     * @inheritDoc
     */
    public function getAliases(): array
    {
        return [];
    }
}
