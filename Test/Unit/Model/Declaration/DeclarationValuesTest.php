<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Unit\Model\Declaration;

use Hryvinskyi\CookieConsent\Api\Data\StorageKind;
use Hryvinskyi\CookieConsent\Api\Exception\InvalidPolicyException;
use Hryvinskyi\CookieConsent\Api\Exception\InvalidPolicyReason;
use Hryvinskyi\CookieConsent\Model\Consent\CategoryCodeGrammar;
use Hryvinskyi\CookieConsent\Model\Declaration\DeclarationCategory;
use Hryvinskyi\CookieConsent\Model\Declaration\DeclarationData;
use Hryvinskyi\CookieConsent\Model\Declaration\DeclarationTracker;
use PHPUnit\Framework\TestCase;

/**
 * A declared category's code is in the grammar and a declaration's codes are distinct; the values hold what they
 * were given
 */
class DeclarationValuesTest extends TestCase
{
    public function testACategoryCodeOutsideTheGrammarIsRefused(): void
    {
        try {
            new DeclarationCategory(new CategoryCodeGrammar(), 'Not A Code', false, 'Name', '', []);
            self::fail('A category with a code outside the grammar was built.');
        } catch (InvalidPolicyException $exception) {
            self::assertSame(InvalidPolicyReason::InvalidCode, $exception->getReason());
        }
    }

    public function testTwoCategoriesWithOneCodeAreRefused(): void
    {
        $category = new DeclarationCategory(new CategoryCodeGrammar(), 'statistics', false, 'Statistics', '', []);

        try {
            new DeclarationData([$category, $category]);
            self::fail('A declaration with a repeated code was built.');
        } catch (InvalidPolicyException $exception) {
            self::assertSame(InvalidPolicyReason::DuplicateCode, $exception->getReason());
        }
    }

    public function testTheValuesHoldWhatTheyWereGiven(): void
    {
        $tracker = new DeclarationTracker('_ga*', StorageKind::LocalStorage, 'Shop', 'https://a.example', 'P', 'R');
        $category = new DeclarationCategory(new CategoryCodeGrammar(), 'necessary', true, 'N', 'D', [$tracker]);
        $declaration = new DeclarationData([$category]);

        self::assertSame([$category], $declaration->getCategories());
        self::assertSame(['necessary', true, 'N', 'D', [$tracker]], [
            $category->getCode(),
            $category->isEssential(),
            $category->getName(),
            $category->getDescription(),
            $category->getTrackers(),
        ]);
        self::assertSame(
            ['_ga*', StorageKind::LocalStorage, 'Shop', 'https://a.example', 'P', 'R'],
            [
                $tracker->getPattern(),
                $tracker->getStorageKind(),
                $tracker->getProvider(),
                $tracker->getProviderUrl(),
                $tracker->getPurpose(),
                $tracker->getRetention(),
            ]
        );
    }
}
