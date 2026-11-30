<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Unit\Model\Consent;

use Hryvinskyi\CookieConsent\Api\Exception\InvalidPolicyException;
use Hryvinskyi\CookieConsent\Api\Exception\InvalidPolicyReason;
use Hryvinskyi\CookieConsent\Model\Consent\CategoryCodeGrammar;
use Hryvinskyi\CookieConsent\Model\Consent\PolicyCategory;
use PHPUnit\Framework\TestCase;

/**
 * A policy category refuses a code outside the grammar
 */
class PolicyCategoryTest extends TestCase
{
    public function testItKeepsWhatItWasGiven(): void
    {
        $category = new PolicyCategory(new CategoryCodeGrammar(), 'necessary', true, 'Necessary', 'Always on.');

        self::assertSame('necessary', $category->getCode());
        self::assertTrue($category->isEssential());
        self::assertSame('Necessary', $category->getName());
        self::assertSame('Always on.', $category->getDescription());
    }

    public function testACodeOutsideTheGrammarIsRefused(): void
    {
        try {
            new PolicyCategory(new CategoryCodeGrammar(), 'Necessary', true, 'Necessary', '');
        } catch (InvalidPolicyException $exception) {
            self::assertSame(InvalidPolicyReason::InvalidCode, $exception->getReason());
            return;
        }

        self::fail('The category was not refused.');
    }
}
