<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Unit\Model\Suggestion\Area;

use Hryvinskyi\CookieConsent\Model\Suggestion\Area\ApplicationRunArea;
use Magento\Framework\App\State;
use Magento\Framework\Exception\LocalizedException;
use Magento\Framework\Phrase;
use PHPUnit\Framework\TestCase;

/**
 * The area as the application state reports it; a state with no area set reads as no area, whether it throws or
 * answers null
 */
class ApplicationRunAreaTest extends TestCase
{
    public function testTheReportedAreaIsRead(): void
    {
        $state = $this->createStub(State::class);
        $state->method('getAreaCode')->willReturn('frontend');

        self::assertSame('frontend', (new ApplicationRunArea($state))->code());
    }

    public function testAStateThatAnswersNullReadsAsNoArea(): void
    {
        $state = $this->createStub(State::class);
        $state->method('getAreaCode')->willReturn(null);

        self::assertSame('', (new ApplicationRunArea($state))->code());
    }

    public function testAStateThatThrowsReadsAsNoArea(): void
    {
        $state = $this->createStub(State::class);
        $state->method('getAreaCode')->willThrowException(new LocalizedException(new Phrase('Area code is not set')));

        self::assertSame('', (new ApplicationRunArea($state))->code());
    }
}
