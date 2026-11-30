<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Integration\Setup;

use Hryvinskyi\CookieConsent\Setup\Patch\Data\SeedCategories;
use Hryvinskyi\CookieConsent\Setup\Patch\Data\SeedPlatformTrackers;
use Hryvinskyi\CookieConsent\Test\Integration\Model\Catalog\Fixture\CatalogTrackerRows;
use Hryvinskyi\CookieConsent\Test\Integration\Model\Catalog\Fixture\InstalledCatalogues;
use Magento\TestFramework\Fixture\DbIsolation;
use Magento\TestFramework\Helper\Bootstrap;
use PHPUnit\Framework\TestCase;

/**
 * The patch the installation applied declares the form key, follows the category seed, and applying it twice more
 * changes no tracker row
 */
#[DbIsolation(true)]
class SeedPlatformTrackersTest extends TestCase
{
    protected function setUp(): void
    {
        $installed = Bootstrap::getObjectManager()->get(InstalledCatalogues::class);
        self::assertInstanceOf(InstalledCatalogues::class, $installed);
        $installed->assertInstalled();
    }

    public function testTheInstallationAppliedThePatch(): void
    {
        $formKey = $this->rows()->row('cookie', 'form_key');

        self::assertNotNull($formKey, 'The installation declares the form key.');
        self::assertSame('necessary', $formKey['category_code']);
    }

    public function testItFollowsTheCategorySeed(): void
    {
        self::assertSame([SeedCategories::class], SeedPlatformTrackers::getDependencies());
        self::assertSame([], $this->patch()->getAliases());
    }

    public function testApplyingThePatchTwiceChangesNothing(): void
    {
        $before = $this->rows()->all();
        self::assertNotEmpty($before);

        $this->patch()->apply();
        $this->patch()->apply();

        self::assertSame($before, $this->rows()->all());
    }

    private function patch(): SeedPlatformTrackers
    {
        $patch = Bootstrap::getObjectManager()->create(SeedPlatformTrackers::class);
        self::assertInstanceOf(SeedPlatformTrackers::class, $patch);

        return $patch;
    }

    private function rows(): CatalogTrackerRows
    {
        $rows = Bootstrap::getObjectManager()->get(CatalogTrackerRows::class);
        self::assertInstanceOf(CatalogTrackerRows::class, $rows);

        return $rows;
    }
}
