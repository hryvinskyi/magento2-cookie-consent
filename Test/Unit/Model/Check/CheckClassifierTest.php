<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Unit\Model\Check;

use Hryvinskyi\CookieConsent\Api\Data\StorageKind;
use Hryvinskyi\CookieConsent\Model\Check\NameClass;
use PHPUnit\Framework\TestCase;

/**
 * What the server makes of a name: necessary by a declared pattern of the essential category or as a consent
 * cookie, optional by a pattern of another category, not declared, or the agent's own
 */
class CheckClassifierTest extends TestCase
{
    /** @var CheckKit */
    private CheckKit $kit;

    protected function setUp(): void
    {
        $this->kit = new CheckKit();
    }

    public function testANameAnEssentialTrackerDeclaresIsNecessary(): void
    {
        self::assertSame(NameClass::Necessary, $this->classify('form_key', StorageKind::Cookie));
    }

    public function testTheConsentCookiesAreNecessary(): void
    {
        foreach (['', '_test', '_test_mode'] as $suffix) {
            self::assertSame(NameClass::Necessary, $this->classify(CheckKit::COOKIE . $suffix, StorageKind::Cookie));
        }
    }

    public function testANameATrackerOfAnotherCategoryDeclaresIsOptional(): void
    {
        self::assertSame(NameClass::Optional, $this->classify('_stat_id', StorageKind::Cookie));
        self::assertTrue(NameClass::Optional->needsConsent());
    }

    public function testANameOfACategoryGrantedBeforeADecisionMayBeSetBeforeAChoiceButNotAfterARefusal(): void
    {
        $class = (new CheckKit(false, ['statistics']))->classifier->classify(
            CheckKit::STORE_ID,
            '_stat_id',
            StorageKind::Cookie
        );

        self::assertSame(NameClass::GrantedBeforeDecision, $class);
        self::assertFalse($class->heldBackBeforeDecision());
        self::assertTrue($class->needsConsent());
        self::assertTrue(NameClass::Optional->heldBackBeforeDecision());
    }

    public function testAnUndeclaredNameIsOptionalAndMarkedAsNotDeclared(): void
    {
        self::assertSame(NameClass::Undeclared, $this->classify('_track_id', StorageKind::Cookie));
        self::assertTrue(NameClass::Undeclared->needsConsent());
    }

    public function testADeclaredNameOfAnotherStorageKindIsNotDeclared(): void
    {
        self::assertSame(NameClass::Undeclared, $this->classify('form_key', StorageKind::LocalStorage));
    }

    public function testTheAgentsOwnKeysAreItsOwn(): void
    {
        self::assertSame(NameClass::Own, $this->classify('hryvinskyi-consent-check-run', StorageKind::SessionStorage));
        self::assertFalse(NameClass::Own->needsConsent());
    }

    private function classify(string $name, StorageKind $kind): NameClass
    {
        return $this->kit->classifier->classify(CheckKit::STORE_ID, $name, $kind);
    }
}
