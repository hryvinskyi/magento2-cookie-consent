<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\ResourceModel;

use Hryvinskyi\CookieConsent\Model\Rule\BlockingRule;
use Magento\Framework\DB\Adapter\AdapterInterface;
use Magento\Framework\Model\AbstractModel;
use Magento\Framework\Model\ResourceModel\Db\AbstractDb;

/**
 * Stores blocking rules, one row each; their patterns are rows of the pattern table
 *
 * The category code is a foreign key to the category table without cascade: the database refuses to remove a
 * category a rule names. The timestamps are the database's own.
 */
class Rule extends AbstractDb
{
    public const TABLE = 'hryvinskyi_cookie_consent_rule';

    /**
     * Bind the resource to its table
     *
     * @return void
     */
    protected function _construct(): void
    {
        $this->_init(self::TABLE, BlockingRule::ID);
    }

    /**
     * Whether any rule, active or not, names the category
     *
     * @param string $categoryCode
     * @return bool
     */
    public function isCategoryNamed(string $categoryCode): bool
    {
        $connection = $this->connection();
        $select = $connection->select()
            ->from($this->getMainTable(), [BlockingRule::ID])
            ->where(BlockingRule::CATEGORY_CODE . ' = ?', $categoryCode)
            ->limit(1);

        return (bool) $connection->fetchOne($select);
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
     * The connection the rule table lives on
     *
     * @return AdapterInterface
     */
    private function connection(): AdapterInterface
    {
        return $this->getConnection()
            ?: throw new \LogicException('The cookie consent rule table has no database connection.');
    }
}
