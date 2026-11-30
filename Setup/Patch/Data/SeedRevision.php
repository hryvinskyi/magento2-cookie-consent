<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Setup\Patch\Data;

use Hryvinskyi\CookieConsent\Api\Data\RevisionCause;
use Hryvinskyi\CookieConsent\Model\ResourceModel\Revision;
use Hryvinskyi\CookieConsent\Model\Revision\PolicyRevision;
use Magento\Framework\Setup\ModuleDataSetupInterface;
use Magento\Framework\Setup\Patch\DataPatchInterface;

/**
 * Installs the first policy revision
 *
 * Writes revision 1, caused by the installation, when the history is empty, so every consent on a fresh
 * installation is given under 1. A history that holds any row is left as it is, so applying the patch again
 * changes nothing. The row is written directly; the categories are seeded directly too, so installing raises
 * nothing else.
 */
class SeedRevision implements DataPatchInterface
{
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
        $table = $this->setup->getTable(Revision::TABLE);
        $anyRevision = $connection->fetchOne($connection->select()->from($table, [Revision::REVISION])->limit(1));
        if (!is_numeric($anyRevision)) {
            $connection->insert(
                $table,
                [
                    Revision::REVISION => PolicyRevision::FIRST,
                    Revision::CAUSE => RevisionCause::Installed->value,
                    Revision::DETAIL => '',
                ]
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
