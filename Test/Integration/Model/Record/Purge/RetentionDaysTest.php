<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Integration\Model\Record\Purge;

use Hryvinskyi\CookieConsent\Model\Config\Backend\RetentionDays;
use Hryvinskyi\CookieConsent\Model\Config\RecordSettings;
use Magento\Framework\Exception\ValidatorException;
use Magento\TestFramework\Helper\Bootstrap;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * The retention setting's backend model, built by the container, refuses a value outside 400 to 3 650 days and says
 * why the floor is 400; nothing is saved
 */
class RetentionDaysTest extends TestCase
{
    public function testFourHundredLessADayIsRefusedWithTheReasonForTheFloor(): void
    {
        try {
            $this->backend('399')->beforeSave();
            self::fail('A retention of 399 days was accepted.');
        } catch (ValidatorException $exception) {
            self::assertSame(
                'The record retention must be a whole number of days from 400 to 3650. A consent lasts up to 400 '
                . 'days, and its record is the proof of it, so a record is kept at least that long.',
                $exception->getMessage()
            );
        }
    }

    /**
     * @return array<string, array{string}>
     */
    public static function refused(): array
    {
        return [
            'one over the highest' => ['3651'],
            'zero' => ['0'],
            'negative' => ['-400'],
            'a fraction' => ['400.5'],
            'text' => ['forever'],
            'empty' => [''],
        ];
    }

    #[DataProvider('refused')]
    public function testAValueOutsideTheBoundsIsRefused(string $value): void
    {
        $this->expectException(ValidatorException::class);

        $this->backend($value)->beforeSave();
    }

    public function testTheBoundsAreAcceptedAndStoredWithoutWhitespace(): void
    {
        $floor = $this->backend(' 400 ');
        $floor->beforeSave();
        $highest = $this->backend('3650');
        $highest->beforeSave();

        self::assertSame('400', $floor->getValue());
        self::assertSame('3650', $highest->getValue());
    }

    private function backend(string $value): RetentionDays
    {
        $backend = Bootstrap::getObjectManager()->create(RetentionDays::class);
        self::assertInstanceOf(RetentionDays::class, $backend);
        $backend->setPath(RecordSettings::XML_PATH_RETENTION_DAYS);
        $backend->setValue($value);

        return $backend;
    }
}
