<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Unit\Model\Milestone;

use Hryvinskyi\CookieConsent\Model\Milestone\FlagMilestones;
use Magento\Framework\FlagManager;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;

/**
 * Each moment is one flag under the module's prefix; what a flag holds reads as a moment only when it is one, and a
 * code outside its grammar never reaches the flags
 */
class FlagMilestonesTest extends TestCase
{
    private const FLAG = 'hryvinskyi_cookie_consent_milestone_visits_counting_since';

    /**
     * @var FlagManager&MockObject
     */
    private FlagManager $flags;

    protected function setUp(): void
    {
        $this->flags = $this->createMock(FlagManager::class);
    }

    public function testRecordingSavesTheMomentUnderThePrefixedCode(): void
    {
        $this->flags->expects(self::once())->method('saveFlag')->with(self::FLAG, 1794528000);

        (new FlagMilestones($this->flags))->record('visits_counting_since', 1794528000);
    }

    public function testClearingDeletesTheFlag(): void
    {
        $this->flags->expects(self::once())->method('deleteFlag')->with(self::FLAG);

        (new FlagMilestones($this->flags))->clear('visits_counting_since');
    }

    /**
     * @return array<string, array{mixed, int|null}>
     */
    public static function stored(): array
    {
        return [
            'a number' => [1794528000, 1794528000],
            'digits' => ['1794528000', 1794528000],
            'nothing' => [null, null],
            'a negative number' => [-5, null],
            'a fraction' => [1.5, null],
            'a word' => ['yesterday', null],
            'a list' => [[1794528000], null],
            'too many digits' => ['1234567890123456789', null],
        ];
    }

    #[DataProvider('stored')]
    public function testWhatAFlagHoldsReadsAsAMomentOnlyWhenItIsOne(mixed $data, ?int $moment): void
    {
        $this->flags->method('getFlagData')->with(self::FLAG)->willReturn($data);

        self::assertSame($moment, (new FlagMilestones($this->flags))->get('visits_counting_since'));
    }

    public function testAMomentBefore1970IsRefused(): void
    {
        $this->flags->expects(self::never())->method('saveFlag');
        $this->expectException(\InvalidArgumentException::class);

        (new FlagMilestones($this->flags))->record('visits_counting_since', -1);
    }

    /**
     * @return array<string, array{string}>
     */
    public static function badCodes(): array
    {
        return [
            'empty' => [''],
            'upper case' => ['Visits'],
            'a leading digit' => ['1visits'],
            'a space' => ['visits since'],
            'too long' => [str_repeat('a', 65)],
        ];
    }

    #[DataProvider('badCodes')]
    public function testACodeOutsideItsGrammarNeverReachesTheFlags(string $code): void
    {
        $this->flags->expects(self::never())->method(self::anything());
        $this->expectException(\InvalidArgumentException::class);

        (new FlagMilestones($this->flags))->get($code);
    }
}
