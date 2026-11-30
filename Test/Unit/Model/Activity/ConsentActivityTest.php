<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Unit\Model\Activity;

use Hryvinskyi\CookieConsent\Model\Activity\ConsentActivity;
use Hryvinskyi\CookieConsent\Model\Config\TestModeSettings;
use Hryvinskyi\CookieConsent\Model\Cookie\ConsentCookieNames;
use Hryvinskyi\CookieConsent\Model\Cookie\CookieNameGrammar;
use Hryvinskyi\CookieConsent\Model\Request\TestModeRequest;
use Hryvinskyi\CookieConsent\Test\Unit\Fake\ConsentSettingsFake;
use Hryvinskyi\CookieConsent\Test\Unit\Fake\ScopeConfigFake;
use Magento\Framework\App\RequestInterface;
use Magento\Framework\Stdlib\Cookie\CookieReaderInterface;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * The port's truth table over the real request reader: the module on or off for the store, test mode on or off, and
 * what the request carries — `consent_test=1`, the marker, neither, or `consent_test=0` beside the marker
 */
class ConsentActivityTest extends TestCase
{
    private const STORE = 3;
    private const MARKER = 'hryvinskyi_cookie_consent_test_mode';

    /**
     * What each request carries: the parameter's value and the marker cookie's
     *
     * @var array<string, array{0: string|null, 1: string|null}>
     */
    private const REQUESTS = [
        'the parameter' => ['1', null],
        'the marker' => [null, '1'],
        'neither' => [null, null],
        'the leaving parameter beside the marker' => ['0', '1'],
        'the parameter beside the marker' => ['1', '1'],
        'a marker of another value' => [null, 'yes'],
        'a parameter of another value' => ['yes', null],
    ];

    /**
     * Which requests are test requests when test mode is on
     *
     * @var array<string, bool>
     */
    private const TEST_WHEN_ON = [
        'the parameter' => true,
        'the marker' => true,
        'neither' => false,
        'the leaving parameter beside the marker' => false,
        'the parameter beside the marker' => true,
        'a marker of another value' => false,
        'a parameter of another value' => false,
    ];

    /**
     * @return array<string, array{bool, bool, string|null, string|null, bool, bool, bool}>
     */
    public static function cases(): array
    {
        $cases = [];
        foreach ([true, false] as $module) {
            foreach ([true, false] as $testMode) {
                foreach (self::REQUESTS as $label => [$parameter, $marker]) {
                    $test = $testMode && self::TEST_WHEN_ON[$label];
                    $name = sprintf(
                        'module %s, test mode %s, %s',
                        $module ? 'on' : 'off',
                        $testMode ? 'on' : 'off',
                        $label
                    );
                    $cases[$name] = [
                        $module,
                        $testMode,
                        $parameter,
                        $marker,
                        $module || $test,
                        $test,
                        $module || $testMode,
                    ];
                }
            }
        }

        return $cases;
    }

    #[DataProvider('cases')]
    public function testTheAnswersFollowTheModuleTestModeAndTheRequest(
        bool $module,
        bool $testMode,
        ?string $parameter,
        ?string $marker,
        bool $active,
        bool $test,
        bool $served
    ): void {
        $activity = $this->activity($module, $testMode, $parameter, $marker);

        self::assertSame($active, $activity->isActive(self::STORE), 'isActive');
        self::assertSame($test, $activity->isTestRequest(), 'isTestRequest');
        self::assertSame($served, $activity->isServed(self::STORE), 'isServed');
    }

    public function testTheStoreAskedIsTheStoreWhoseSettingIsRead(): void
    {
        $settings = new ConsentSettingsFake();
        $settings->disabledStores = [self::STORE];
        $activity = new ConsentActivity(
            $settings,
            new TestModeSettings(new ScopeConfigFake()),
            $this->request(null, null)
        );

        self::assertFalse($activity->isActive(self::STORE));
        self::assertTrue($activity->isActive(self::STORE + 1));
        self::assertFalse($activity->isServed(self::STORE));
    }

    public function testWithTestModeOffNothingOfTheRequestIsRead(): void
    {
        $request = $this->createMock(RequestInterface::class);
        $request->expects(self::never())->method('getParam');
        $cookies = $this->createMock(CookieReaderInterface::class);
        $cookies->expects(self::never())->method('getCookie');
        $activity = new ConsentActivity(
            new ConsentSettingsFake(false),
            new TestModeSettings(new ScopeConfigFake()),
            new TestModeRequest($request, $cookies, $this->names())
        );

        self::assertFalse($activity->isActive(self::STORE));
        self::assertFalse($activity->isTestRequest());
        self::assertFalse($activity->isServed(self::STORE));
    }

    private function activity(bool $module, bool $testMode, ?string $parameter, ?string $marker): ConsentActivity
    {
        return new ConsentActivity(
            new ConsentSettingsFake($module),
            new TestModeSettings(new ScopeConfigFake([TestModeSettings::XML_PATH_TEST_MODE => $testMode ? '1' : '0'])),
            $this->request($parameter, $marker)
        );
    }

    private function request(?string $parameter, ?string $marker): TestModeRequest
    {
        $request = $this->createStub(RequestInterface::class);
        $request->method('getParam')->willReturnMap([[TestModeRequest::PARAM, null, $parameter]]);
        $cookies = $this->createStub(CookieReaderInterface::class);
        $cookies->method('getCookie')->willReturnMap([[self::MARKER, null, $marker]]);

        return new TestModeRequest($request, $cookies, $this->names());
    }

    private function names(): ConsentCookieNames
    {
        return new ConsentCookieNames(new ScopeConfigFake(), new CookieNameGrammar());
    }
}
