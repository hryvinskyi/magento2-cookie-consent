<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Unit\Model\Wizard;

use Hryvinskyi\CookieConsent\Api\Data\RuleSourceStatus;
use Hryvinskyi\CookieConsent\Model\Data\TagManagement;
use Hryvinskyi\CookieConsent\Model\Wizard\ContributedRuleSwitches;
use Hryvinskyi\CookieConsent\Model\Wizard\Section\RowsSection;
use Hryvinskyi\CookieConsent\Model\Wizard\SettingFlags;
use Hryvinskyi\CookieConsent\Test\Unit\Fake\BlockingRuleSourceFake;
use Hryvinskyi\CookieConsent\Test\Unit\Fake\DescribingRuleSourceFake;
use Hryvinskyi\CookieConsent\Test\Unit\Fake\RuleSourceDescriptionFactoryFake;
use Hryvinskyi\CookieConsent\Test\Unit\Fake\StorefrontStoresFake;
use Hryvinskyi\CookieConsent\Test\Unit\Model\Wizard\Fake\ManagedRowsFake;
use PHPUnit\Framework\TestCase;

/**
 * The `rows` section prints each usable contributed row with its settings, its fallbacks and enabled keys, the title
 * and status its source describes, and whether the step may edit it: a row whose address another module manages on
 * any store view is read-only as `managed` with that module's label and note, which wins over an enabled setting that
 * is off (`switched_off`); a row with neither is editable
 */
class RowsSectionTest extends TestCase
{
    use ConsentWizardScenario;
    use TrackersBlockingScenario;

    public function testTheSectionIsTheContractDocument(): void
    {
        $section = $this->rowsSection();

        self::assertSame('rows', $section->getKey());
        $this->assertContract($section->getData(), 'extensionData', 'cookie_consent', 'rows');
        self::assertSame([], $this->rowLogger()->records);
    }

    public function testARowAManagementCoversIsReadOnlyWithItsLabelAndNote(): void
    {
        $managedRows = new ManagedRowsFake([
            1 => [
                'addresses' => ['tags.example.net/tag.js'],
                'management' => new TagManagement(['tags.example.net'], 'Sample Tag Manager', 'Loads them itself.'),
            ],
        ]);

        $row = $this->rowsSection(null, null, $managedRows)->getData()['sample'] ?? [];

        self::assertSame(
            [
                'managedBy' => 'Sample Tag Manager',
                'managedNote' => 'Loads them itself.',
                'readOnly' => true,
                'readOnlyReason' => RowsSection::READ_ONLY_MANAGED,
            ],
            $this->fields($row, ['managedBy', 'managedNote', 'readOnly', 'readOnlyReason'])
        );
    }

    public function testEveryStoreViewIsAskedWithTheRowsAddressesUntilOneIsManaged(): void
    {
        $managedRows = $this->managedRows();

        $this->rowsSection(null, null, $managedRows)->getData();

        self::assertContains([['tags.example.net/tag.js'], 1], $managedRows->asked);
        self::assertContains([['tags.example.net/tag.js'], 2], $managedRows->asked);
    }

    public function testARowWithOneOfTwoEnabledSettingsOffIsSwitchedOff(): void
    {
        $row = $this->rowsSection(null, $this->rowSettings(['sample_tag_used' => '0']))->getData()['sample'] ?? [];

        self::assertSame(
            ['readOnly' => true, 'readOnlyReason' => RowsSection::READ_ONLY_SWITCHED_OFF, 'managedBy' => null],
            $this->fields($row, ['readOnly', 'readOnlyReason', 'managedBy'])
        );
    }

    public function testManagedWinsOverSwitchedOff(): void
    {
        $row = $this->rowsSection(null, $this->rowSettings(['sample_managed_enabled' => '0']))
            ->getData()['sample_managed'] ?? [];

        self::assertSame(
            ['readOnly' => true, 'readOnlyReason' => RowsSection::READ_ONLY_MANAGED],
            $this->fields($row, ['readOnly', 'readOnlyReason'])
        );
    }

    public function testAnEditableRowCarriesItsFallbackSettings(): void
    {
        $row = $this->rowsSection()->getData()['sample'] ?? [];

        self::assertSame(
            [
                'readOnly' => false,
                'readOnlyReason' => null,
                'switchFallback' => 'sample_shared_mode',
                'categoryFallback' => 'sample_shared_category',
                'enabled' => ['sample_enabled', 'sample_tag_used'],
            ],
            $this->fields($row, ['readOnly', 'readOnlyReason', 'switchFallback', 'categoryFallback', 'enabled'])
        );
    }

    public function testASourceThatFailsToDescribeItselfLeavesTheRowWithItsOwnTitle(): void
    {
        $describedElsewhere = (new RuleSourceDescriptionFactoryFake())->create(
            'Sample tags described',
            RuleSourceStatus::PassedThrough,
            '',
            'Told the choice.',
            []
        );
        $sources = $this->sourceCodes([
            'sample' => new DescribingRuleSourceFake('sample', [2 => $describedElsewhere]),
            'sample_paused' => new BlockingRuleSourceFake('sample_paused'),
            'sample_managed' => new BlockingRuleSourceFake('sample_managed'),
        ]);
        $section = new RowsSection(
            new ContributedRuleSwitches($this->rowDescriptors(), $sources, $this->rowLogger(), $this->declaredRows()),
            $sources,
            $this->managedRows(),
            new StorefrontStoresFake([1, 2]),
            new SettingFlags($this->rowDescriptors(), $this->rowSettings()),
            $this->rowLogger()
        );

        $row = $section->getData()['sample'] ?? [];

        self::assertSame(
            ['title' => 'Sample tags', 'status' => null, 'reason' => null],
            $this->fields($row, ['title', 'status', 'reason'])
        );
        self::assertCount(1, $this->rowLogger()->records);
    }

    public function testNoRowsGiveAnEmptySection(): void
    {
        self::assertSame([], $this->rowsSection($this->switches([]))->getData());
    }

    /**
     * The fields of a row, each present
     *
     * @param array<string, mixed> $row
     * @param list<string> $names
     * @return array<string, mixed>
     */
    private function fields(array $row, array $names): array
    {
        $fields = [];
        foreach ($names as $name) {
            self::assertArrayHasKey($name, $row);
            $fields[$name] = $row[$name];
        }

        return $fields;
    }
}
