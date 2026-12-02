<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Integration\Controller\Adminhtml;

use Hryvinskyi\CookieConsent\Api\Data\RevisionCause;
use Hryvinskyi\CookieConsent\Api\PolicyRevisionInterface;
use Hryvinskyi\CookieConsent\Test\Integration\Fixture\RevisionHistoryRows;
use Magento\Config\Model\Config;
use Magento\Framework\App\ResourceConnection;
use Magento\Framework\Exception\ValidatorException;
use Magento\Framework\ObjectManagerInterface;
use Magento\TestFramework\Fixture\AppArea;
use Magento\TestFramework\Fixture\DbIsolation;
use Magento\TestFramework\Helper\Bootstrap;
use PHPUnit\Framework\TestCase;

/**
 * The module's section saved through the platform's configuration model: the revision field raises the revision
 * and never stores a row, the banner's colours and stacking level are checked (the accent must be a colour, an own
 * colour may also be left empty, and a refused colour names its field), and a field drawn in another fieldset is
 * stored under the path it always had
 */
#[AppArea('adminhtml')]
#[DbIsolation(true)]
class ConfigPageSaveTest extends TestCase
{
    private const SECTION = 'hryvinskyi_cookie_consent';
    private const REVISION_PATH = 'hryvinskyi_cookie_consent/general/revision';

    /**
     * @var ObjectManagerInterface
     */
    private ObjectManagerInterface $objectManager;

    protected function setUp(): void
    {
        $this->objectManager = Bootstrap::getObjectManager();
    }

    public function testARevisionAboveTheCurrentOneRaisesItOnceAndStoresNoRow(): void
    {
        $before = $this->revision()->current();

        $this->save(['general' => ['revision' => (string) ($before + 5)]]);

        $raised = $this->rows()->above($before);
        self::assertCount(1, $raised, 'One raise, whatever number was typed.');
        [$raise] = $raised;
        self::assertSame('manual', $raise['cause']);
        self::assertSame($raise['revision'], $this->revision()->current());
        self::assertSame([], $this->stored(self::REVISION_PATH));
    }

    public function testTheCurrentRevisionChangesNothingAndStoresNoRow(): void
    {
        $before = $this->revision()->current();

        $this->save(['general' => ['revision' => (string) $before]]);

        self::assertSame([], $this->rows()->above($before));
        self::assertSame([], $this->stored(self::REVISION_PATH));
    }

    public function testALowerRevisionIsRefusedAndStoresNothing(): void
    {
        $current = $this->revision()->raise(RevisionCause::Manual);

        try {
            $this->save(['general' => ['revision' => (string) ($current - 1)]]);
            self::fail('A lower revision must be refused.');
        } catch (ValidatorException $e) {
            self::assertSame(sprintf('The revision can only go up. It is %d now.', $current), $e->getMessage());
        }

        self::assertSame($current, $this->revision()->current());
        self::assertSame([], $this->rows()->above($current));
        self::assertSame([], $this->stored(self::REVISION_PATH));
    }

    public function testAnAccentThatIsNotASixDigitColourIsRefused(): void
    {
        try {
            $this->save(['banner' => ['accent' => 'brown']]);
            self::fail('A colour name must be refused.');
        } catch (ValidatorException $e) {
            self::assertSame(
                'The field "Accent Colour" cannot be saved: "brown" is not a six-digit colour such as #1a2b3c.',
                $e->getMessage()
            );
        }

        self::assertSame([], $this->stored('hryvinskyi_cookie_consent/banner/accent'));
    }

    public function testAnAccentIsStoredInLowerCase(): void
    {
        $this->save(['banner' => ['accent' => '#8C4A2B']]);

        self::assertSame(['#8c4a2b'], $this->stored('hryvinskyi_cookie_consent/banner/accent'));
    }

    public function testTheBannersOwnColoursAreStoredInLowerCase(): void
    {
        $this->save(['banner' => ['background' => '#ABCDEF', 'text' => '#A1B2C3', 'button_text' => '#FFFFFF']]);

        self::assertSame(['#abcdef'], $this->stored('hryvinskyi_cookie_consent/banner/background'));
        self::assertSame(['#a1b2c3'], $this->stored('hryvinskyi_cookie_consent/banner/text'));
        self::assertSame(['#ffffff'], $this->stored('hryvinskyi_cookie_consent/banner/button_text'));
    }

    public function testTheBannersOwnColoursSavedEmptyAreStoredEmpty(): void
    {
        $this->save(['banner' => ['background' => '', 'text' => ' ', 'button_text' => '']]);

        self::assertSame([''], $this->stored('hryvinskyi_cookie_consent/banner/background'));
        self::assertSame([''], $this->stored('hryvinskyi_cookie_consent/banner/text'));
        self::assertSame([''], $this->stored('hryvinskyi_cookie_consent/banner/button_text'));
    }

    public function testAStackingLevelThatIsNotAWholeNumberIsRefused(): void
    {
        try {
            $this->save(['banner' => ['z_index' => '9x']]);
            self::fail('A stacking level with a unit must be refused.');
        } catch (ValidatorException $e) {
            self::assertSame('Enter a whole number.', $e->getMessage());
        }

        self::assertSame([], $this->stored('hryvinskyi_cookie_consent/banner/z_index'));
    }

    public function testAFieldDrawnInAnotherFieldsetIsStoredUnderItsOwnPath(): void
    {
        $this->save([
            'consent' => ['retention_days' => '730'],
            'observations' => ['run_cap' => '7'],
            'gate' => ['mode' => 'declared'],
            'developer' => ['delivery' => 'inline'],
        ]);

        self::assertSame(['730'], $this->stored('hryvinskyi_cookie_consent/records/retention_days'));
        self::assertSame(['7'], $this->stored('hryvinskyi_cookie_consent/suggestions/run_cap'));
        self::assertSame(['declared'], $this->stored('hryvinskyi_cookie_consent/guard/mode'));
        self::assertSame(['inline'], $this->stored('hryvinskyi_cookie_consent/runtime/delivery'));
        self::assertSame([], $this->stored('hryvinskyi_cookie_consent/consent/retention_days'));
        self::assertSame([], $this->stored('hryvinskyi_cookie_consent/observations/run_cap'));
        self::assertSame([], $this->stored('hryvinskyi_cookie_consent/gate/mode'));
        self::assertSame([], $this->stored('hryvinskyi_cookie_consent/developer/delivery'));
    }

    public function testTheNeverBlockPagesAreStoredNormalised(): void
    {
        $this->save(['gate' => ['skip_paths' => " /checkout \r\n\r\n/customer/account/login\n/checkout"]]);

        self::assertSame(
            ["/checkout\n/customer/account/login"],
            $this->stored('hryvinskyi_cookie_consent/gate/skip_paths')
        );
    }

    /**
     * Save fields of the section at the default scope, as the configuration page posts them
     *
     * @param array<string, array<string, string>> $groups each group to its fields and their values
     */
    private function save(array $groups): void
    {
        $posted = [];
        foreach ($groups as $group => $fields) {
            foreach ($fields as $field => $value) {
                $posted[$group]['fields'][$field] = ['value' => $value];
            }
        }

        $config = $this->objectManager->create(Config::class);
        self::assertInstanceOf(Config::class, $config);
        $config->setData('section', self::SECTION);
        $config->setData('groups', $posted);
        $config->save();
    }

    /**
     * The values stored for a path at the default scope
     *
     * @param string $path
     * @return list<string>
     */
    private function stored(string $path): array
    {
        $resource = $this->objectManager->get(ResourceConnection::class);
        self::assertInstanceOf(ResourceConnection::class, $resource);
        $connection = $resource->getConnection();
        $select = $connection->select()
            ->from($resource->getTableName('core_config_data'), ['value'])
            ->where('path = ?', $path)
            ->where('scope = ?', 'default');

        $values = [];
        foreach ($connection->fetchCol($select) as $value) {
            $values[] = is_scalar($value) ? (string) $value : '';
        }

        return $values;
    }

    private function revision(): PolicyRevisionInterface
    {
        $revision = $this->objectManager->get(PolicyRevisionInterface::class);
        self::assertInstanceOf(PolicyRevisionInterface::class, $revision);

        return $revision;
    }

    private function rows(): RevisionHistoryRows
    {
        $rows = $this->objectManager->get(RevisionHistoryRows::class);
        self::assertInstanceOf(RevisionHistoryRows::class, $rows);

        return $rows;
    }
}
