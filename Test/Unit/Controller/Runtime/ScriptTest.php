<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Unit\Controller\Runtime;

use Hryvinskyi\CookieConsent\Controller\Runtime\Script;
use Hryvinskyi\CookieConsent\Model\Runtime\ScriptFingerprint;
use Hryvinskyi\CookieConsent\Test\Unit\Fake\ConsentActivityFake;
use Hryvinskyi\CookieConsent\Test\Unit\Fake\ConsentSettingsFake;
use Hryvinskyi\CookieConsent\Test\Unit\Fake\RequestFake;
use Hryvinskyi\CookieConsent\Test\Unit\Model\Runtime\Fake\RuntimeScriptFake;
use Magento\Framework\App\RequestInterface;
use Magento\Framework\Controller\ResultFactory;
use PHPUnit\Framework\TestCase;

/**
 * The external script answers the store's runtime, cached for a year only at the current script's address
 */
class ScriptTest extends TestCase
{
    public function testTheCurrentAddressGetsTheScriptCachedForAYear(): void
    {
        $result = $this->execute(
            new ConsentSettingsFake(true),
            'parts.run();',
            (new ScriptFingerprint())->of('parts.run();')
        );

        self::assertSame('parts.run();', $result->contents());
        self::assertSame('application/javascript; charset=utf-8', $result->header('Content-Type'));
        self::assertSame('public, max-age=31536000, immutable', $result->header('Cache-Control'));
        self::assertNull($result->code());
    }

    public function testAnOutdatedAddressGetsTheCurrentScriptUncached(): void
    {
        $result = $this->execute(new ConsentSettingsFake(true), 'parts.run();', '0123456789abcdef');

        self::assertSame('parts.run();', $result->contents());
        self::assertSame('no-store', $result->header('Cache-Control'));
    }

    public function testWithTheModuleOffTheAnswerIsNotFound(): void
    {
        $runtime = new RuntimeScriptFake('parts.run();');
        $result = $this->execute(new ConsentSettingsFake(false), 'parts.run();', 'x', $runtime);

        self::assertSame(404, $result->code());
        self::assertSame('', $result->contents());
        self::assertSame([], $runtime->asked);
    }

    public function testAnUnavailableScriptIsNotFound(): void
    {
        $result = $this->execute(new ConsentSettingsFake(true), '', 'x');

        self::assertSame(404, $result->code());
        self::assertSame('no-store', $result->header('Cache-Control'));
    }

    public function testWithTheModuleOffATestRequestGetsTheScript(): void
    {
        $result = $this->execute(
            new ConsentSettingsFake(false),
            'parts.run();',
            (new ScriptFingerprint())->of('parts.run();'),
            null,
            true
        );

        self::assertSame('parts.run();', $result->contents());
        self::assertNull($result->code());
    }

    private function execute(
        ConsentSettingsFake $settings,
        string $script,
        string $fingerprint,
        ?RuntimeScriptFake $runtime = null,
        bool $testRequest = false
    ): RawSpy {
        $result = new RawSpy();
        $results = $this->createMock(ResultFactory::class);
        $results->method('create')->with(ResultFactory::TYPE_RAW)->willReturn($result);
        $request = $this->createMock(RequestInterface::class);
        $request->method('getParam')->willReturnMap([[Script::FINGERPRINT_PARAM, null, $fingerprint]]);

        $answer = (new Script(
            $request,
            $results,
            new RequestFake(1),
            new ConsentActivityFake($settings, $testRequest, $testRequest),
            $runtime ?? new RuntimeScriptFake($script),
            new ScriptFingerprint()
        ))->execute();
        self::assertSame($result, $answer);

        return $result;
    }
}
