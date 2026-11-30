<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Integration\Model\Declaration\Fixture;

use Magento\Framework\App\Cache\TypeListInterface;
use Magento\Framework\App\ResourceConnection;
use Magento\Store\Model\StoreManagerInterface;
use Magento\TestFramework\Helper\Bootstrap;

/**
 * A translation of one tracker phrase for the second fixture store, written into the platform's translation table
 *
 * Only this fixture writes the table, inside the test's database transaction. The translation cache is cleaned
 * after the row is written and again when the test ends, so no cached wording outlives the row.
 */
class TrackerPhraseTranslation
{
    public const STORE_CODE = 'fixture_second_store';
    public const LOCALE = 'de_DE';
    public const PHRASE = 'Remembers the products you viewed recently.';
    public const TRANSLATION = 'Merkt sich die Produkte, die Sie zuletzt angesehen haben.';

    /**
     * The second fixture store's id
     *
     * @return int
     */
    public static function storeId(): int
    {
        $storeManager = Bootstrap::getObjectManager()->get(StoreManagerInterface::class);
        if (!$storeManager instanceof StoreManagerInterface) {
            throw new \LogicException('The container does not resolve the store manager.');
        }

        return (int) $storeManager->getStore(self::STORE_CODE)->getId();
    }

    /**
     * Write the translation and clean the translation cache
     *
     * @return void
     */
    public static function write(): void
    {
        $resource = Bootstrap::getObjectManager()->get(ResourceConnection::class);
        if (!$resource instanceof ResourceConnection) {
            throw new \LogicException('The container does not resolve the resource connection.');
        }
        $resource->getConnection()->insert(
            $resource->getTableName('translation'),
            [
                'string' => self::PHRASE,
                'store_id' => self::storeId(),
                'translate' => self::TRANSLATION,
                'locale' => self::LOCALE,
                'crc_string' => crc32(self::PHRASE),
            ]
        );
        self::cleanCache();
    }

    /**
     * Clean the translation cache
     *
     * @return void
     */
    public static function cleanCache(): void
    {
        $typeList = Bootstrap::getObjectManager()->get(TypeListInterface::class);
        if (!$typeList instanceof TypeListInterface) {
            throw new \LogicException('The container does not resolve the cache type list.');
        }
        $typeList->cleanType('translate');
    }
}
