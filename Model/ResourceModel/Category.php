<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\ResourceModel;

use Hryvinskyi\CookieConsent\Api\Data\CategoryInterface;
use Hryvinskyi\CookieConsent\Model\Category\Category as CategoryModel;
use Magento\Framework\DB\Adapter\AdapterInterface;
use Magento\Framework\Model\AbstractModel;
use Magento\Framework\Model\ResourceModel\Db\AbstractDb;

/**
 * Stores categories, one row each, and their texts in the text table
 *
 * A save writes the row and replaces the category's texts inside the one transaction the save runs in, so a
 * category is never stored with the texts of another state. The timestamps are the database's own.
 */
class Category extends AbstractDb
{
    public const TABLE = 'hryvinskyi_cookie_consent_category';
    public const TEXT_TABLE = 'hryvinskyi_cookie_consent_category_text';

    private const TEXT_CATEGORY_ID = 'category_id';
    private const TEXT_STORE_ID = 'store_id';
    private const TEXT_NAME = 'name';
    private const TEXT_DESCRIPTION = 'description';

    /**
     * Bind the resource to its table
     *
     * @return void
     */
    protected function _construct(): void
    {
        $this->_init(self::TABLE, CategoryModel::ID);
    }

    /**
     * Whether any category has the code
     *
     * @param string $code
     * @return bool
     */
    public function hasCode(string $code): bool
    {
        $connection = $this->connection();
        $select = $connection->select()
            ->from($this->getMainTable(), [CategoryModel::ID])
            ->where(CategoryModel::CODE . ' = ?', $code)
            ->limit(1);

        return (bool) $connection->fetchOne($select);
    }

    /**
     * The number of active categories other than the one with this id
     *
     * @param int|null $exceptId null counts every active category
     * @return int
     */
    public function countActive(?int $exceptId): int
    {
        $connection = $this->connection();
        $select = $connection->select()
            ->from($this->getMainTable(), ['count' => 'COUNT(*)'])
            ->where(CategoryModel::IS_ACTIVE . ' = ?', 1);
        if ($exceptId !== null) {
            $select->where(CategoryModel::ID . ' <> ?', $exceptId);
        }
        $count = $connection->fetchOne($select);

        return is_numeric($count) ? (int) $count : 0;
    }

    /**
     * The texts of these categories, in one query, ordered by category and store
     *
     * @param list<int> $categoryIds
     * @return list<array{category_id: int, store_id: int, name: string, description: string}>
     */
    public function loadTexts(array $categoryIds): array
    {
        if ($categoryIds === []) {
            return [];
        }

        $connection = $this->connection();
        $select = $connection->select()
            ->from(
                $this->getTable(self::TEXT_TABLE),
                [self::TEXT_CATEGORY_ID, self::TEXT_STORE_ID, self::TEXT_NAME, self::TEXT_DESCRIPTION]
            )
            ->where(self::TEXT_CATEGORY_ID . ' IN (?)', $categoryIds)
            ->order([self::TEXT_CATEGORY_ID, self::TEXT_STORE_ID]);

        $texts = [];
        foreach ($connection->fetchAll($select) as $row) {
            if (!is_array($row)) {
                continue;
            }
            $texts[] = [
                'category_id' => $this->intOf($row[self::TEXT_CATEGORY_ID] ?? null),
                'store_id' => $this->intOf($row[self::TEXT_STORE_ID] ?? null),
                'name' => $this->stringOf($row[self::TEXT_NAME] ?? null),
                'description' => $this->stringOf($row[self::TEXT_DESCRIPTION] ?? null),
            ];
        }

        return $texts;
    }

    /**
     * Leave the timestamps to the database
     *
     * @param AbstractModel $object
     * @return $this
     */
    protected function _beforeSave(AbstractModel $object)
    {
        $object->unsetData('created_at');
        $object->unsetData('updated_at');

        return parent::_beforeSave($object);
    }

    /**
     * Replace the category's stored texts with the ones it holds, in the save's transaction
     *
     * @param AbstractModel $object
     * @return $this
     */
    protected function _afterSave(AbstractModel $object)
    {
        $categoryId = $object instanceof CategoryInterface ? $object->getId() : null;
        if ($object instanceof CategoryInterface && $categoryId !== null) {
            $this->replaceTexts($categoryId, $object);
        }

        return parent::_afterSave($object);
    }

    /**
     * Delete the category's text rows and insert the ones it holds
     *
     * @param int $categoryId
     * @param CategoryInterface $category
     * @return void
     */
    private function replaceTexts(int $categoryId, CategoryInterface $category): void
    {
        $connection = $this->connection();
        $table = $this->getTable(self::TEXT_TABLE);
        $connection->delete($table, [self::TEXT_CATEGORY_ID . ' = ?' => $categoryId]);

        $rows = [];
        foreach ($category->getTexts() as $text) {
            if ($text->getName() === '' && $text->getDescription() === '') {
                continue;
            }
            $rows[] = [
                self::TEXT_CATEGORY_ID => $categoryId,
                self::TEXT_STORE_ID => $text->getStoreId(),
                self::TEXT_NAME => $text->getName(),
                self::TEXT_DESCRIPTION => $text->getDescription(),
            ];
        }
        if ($rows !== []) {
            $connection->insertMultiple($table, $rows);
        }
    }

    /**
     * The connection the category tables live on
     *
     * @return AdapterInterface
     */
    private function connection(): AdapterInterface
    {
        return $this->getConnection()
            ?: throw new \LogicException('The cookie consent category tables have no database connection.');
    }

    /**
     * A numeric column as an integer
     *
     * @param mixed $value
     * @return int
     */
    private function intOf(mixed $value): int
    {
        return is_numeric($value) ? (int) $value : 0;
    }

    /**
     * A text column as a string; null reads as empty
     *
     * @param mixed $value
     * @return string
     */
    private function stringOf(mixed $value): string
    {
        return is_string($value) ? $value : '';
    }
}
