<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Unit\Model\Config\Backend;

use Hryvinskyi\CookieConsent\Api\Data\StorageKind;
use Hryvinskyi\CookieConsent\Api\Exception\TrackerRuleReason;
use Hryvinskyi\CookieConsent\Model\Config\Backend\CookieName;
use Hryvinskyi\CookieConsent\Model\Cookie\CookieNameGrammar;
use Hryvinskyi\CookieConsent\Model\Cookie\ConsentCookieNames;
use Hryvinskyi\CookieConsent\Model\Cookie\CookieNameRules;
use Hryvinskyi\CookieConsent\Test\Unit\Model\Config\Backend\Fake\OwnTrackerMoveFake;
use Hryvinskyi\CookieConsent\Test\Unit\Fake\ScopeConfigFake;
use Hryvinskyi\CookieConsent\Test\Unit\Fake\TrackerPatternFactoryFake;
use Hryvinskyi\CookieConsent\Test\Unit\Model\Catalog\Fake\KnownTrackerFactoryFake;
use Hryvinskyi\CookieConsent\Test\Unit\Model\Catalog\Fake\KnownTrackerSourceFake;
use Magento\Framework\Exception\ValidatorException;
use Magento\Framework\Session\Config\ConfigInterface as SessionConfigInterface;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * The consent cookie name setting stores a usable name trimmed, and refuses the rest with the reason worded: not a
 * cookie-name token of 1 to 64 characters, an ending test mode adds, the session cookie's name (the running area's
 * and the listed storefront one), or a name a required platform cookie is declared under; after a save that
 * changed the name, the module's own declared consent cookie is moved from the old name to the new one
 */
class CookieNameTest extends TestCase
{
    use BackendModelCollaborators;

    private const MALFORMED = 'Enter a cookie name of 1 to 64 letters, digits or these characters: !#$%&\'*+-.^_`|~';
    private const TEST_ENDING = 'A cookie name cannot end in "_test" or "_test_mode": test mode adds these endings to '
        . 'it.';
    private const SESSION = 'This is the name of the session cookie. Choose another one: the consent cookie would '
        . 'replace the session and sign every visitor out.';
    private const PLATFORM = 'The store already needs a cookie of this name. Choose another one.';

    /**
     * @return array<string, array{mixed, string}>
     */
    public static function usable(): array
    {
        return [
            'the default' => ['hryvinskyi_cookie_consent', 'hryvinskyi_cookie_consent'],
            'surrounding whitespace' => ['  shop_consent ', 'shop_consent'],
            'every allowed punctuation' => ["a!#$%&'*+-.^_`|~z", "a!#$%&'*+-.^_`|~z"],
            'sixty-four characters' => [str_repeat('c', 64), str_repeat('c', 64)],
            'test inside the name' => ['test_consent', 'test_consent'],
            'a name an optional platform cookie has' => ['optional_cookie', 'optional_cookie'],
        ];
    }

    #[DataProvider('usable')]
    public function testAUsableNameIsStoredTrimmed(mixed $value, string $stored): void
    {
        $model = $this->model($value);

        $model->beforeSave();

        self::assertSame($stored, $model->getValue());
    }

    /**
     * @return array<string, array{mixed, string}>
     */
    public static function refused(): array
    {
        return [
            'empty' => ['', self::MALFORMED],
            'nothing' => [null, self::MALFORMED],
            'a space inside' => ['shop consent', self::MALFORMED],
            'a semicolon' => ['shop;consent', self::MALFORMED],
            'an equals sign' => ['shop=consent', self::MALFORMED],
            'a non-ASCII letter' => ['zgoda_ś', self::MALFORMED],
            'sixty-five characters' => [str_repeat('c', 65), self::MALFORMED],
            'the test ending' => ['shop_consent_test', self::TEST_ENDING],
            'the marker ending' => ['shop_consent_test_mode', self::TEST_ENDING],
            'the running area\'s session cookie' => ['admin', self::SESSION],
            'the storefront\'s session cookie' => ['PHPSESSID', self::SESSION],
            'a required platform cookie' => ['form_key', self::PLATFORM],
            'a name a required platform pattern matches' => ['mage-cache-sessid', self::PLATFORM],
        ];
    }

    #[DataProvider('refused')]
    public function testAnythingElseIsRefusedWithItsReason(mixed $value, string $reason): void
    {
        $this->expectException(ValidatorException::class);
        $this->expectExceptionMessage($reason);

        $this->model($value)->beforeSave();
    }

    public function testAChangedNameMovesTheOwnTrackerFromTheStoredNameToTheNewOne(): void
    {
        $moves = new OwnTrackerMoveFake();
        $model = $this->model(' shop_consent ', 'old_consent', $moves);

        $model->beforeSave();
        $model->afterSave();

        self::assertSame([['old_consent', 'shop_consent']], $moves->moves);
    }

    public function testAStoredNameTheGrammarRefusesIsMovedFromAsTheDefault(): void
    {
        $moves = new OwnTrackerMoveFake();
        $model = $this->model('shop_consent', 'bad name', $moves);

        $model->beforeSave();
        $model->afterSave();

        self::assertSame([['hryvinskyi_cookie_consent', 'shop_consent']], $moves->moves);
    }

    public function testAnUnchangedNameMovesNothing(): void
    {
        $moves = new OwnTrackerMoveFake();
        $model = $this->model('shop_consent', 'shop_consent', $moves);

        $model->beforeSave();
        $model->afterSave();

        self::assertSame([], $moves->moves);
    }

    public function testAMoveTheTrackerRulesRefuseRefusesTheSaveWithTheReasonWorded(): void
    {
        $model = $this->model('shop_consent', 'old_consent', new OwnTrackerMoveFake(TrackerRuleReason::PatternTaken));
        $model->beforeSave();

        $this->expectException(ValidatorException::class);
        $this->expectExceptionMessage(
            'A declared cookie already has this name. Choose another name, or delete that declaration first.'
        );

        $model->afterSave();
    }

    private function model(mixed $value, ?string $stored = null, ?OwnTrackerMoveFake $moves = null): CookieName
    {
        $session = $this->createStub(SessionConfigInterface::class);
        $session->method('getName')->willReturn('admin');
        $factory = new KnownTrackerFactoryFake();
        $platform = new KnownTrackerSourceFake('magento', [
            $factory->create('form_key', StorageKind::Cookie, 'necessary', 'Magento', '', 'p', 'r', true),
            $factory->create('mage-cache-*', StorageKind::Cookie, 'necessary', 'Magento', '', 'p', 'r', true),
            $factory->create('optional_cookie', StorageKind::Cookie, 'preferences', 'Magento', '', 'p', 'r', false),
            $factory->create('shop_key', StorageKind::LocalStorage, 'necessary', 'Magento', '', 'p', 'r', true),
        ]);
        $rules = new CookieNameRules(
            new CookieNameGrammar(),
            $session,
            $platform,
            new TrackerPatternFactoryFake(),
            ['storefront' => 'PHPSESSID']
        );
        $model = new CookieName(
            $this->context(),
            $this->registry(),
            new ScopeConfigFake($stored === null ? [] : [ConsentCookieNames::XML_PATH_COOKIE_NAME => $stored]),
            $this->cacheTypes(),
            $rules,
            new CookieNameGrammar(),
            $moves ?? new OwnTrackerMoveFake()
        );
        $model->setData('path', ConsentCookieNames::XML_PATH_COOKIE_NAME);
        $model->setData('value', $value);

        return $model;
    }
}
