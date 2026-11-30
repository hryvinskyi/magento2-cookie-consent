<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Unit\Model\Check;

use Hryvinskyi\CookieConsent\Model\Check\CheckFingerprint;
use Hryvinskyi\CookieConsent\Model\Runtime\SettingsDocumentInterface;
use Hryvinskyi\CookieConsent\Test\Unit\Fake\ConsentSettingsFake;
use Magento\Framework\Serialize\Serializer\Json;
use PHPUnit\Framework\TestCase;

/**
 * The fingerprint follows what the settings document carries and the "enabled" setting, and nothing else
 */
class CheckFingerprintTest extends TestCase
{
    /**
     * @var array{
     *     v: int,
     *     model: string,
     *     privacySignal: bool,
     *     ui: array{modules: array{banner: string}, trigger: string}
     * }
     */
    private array $document = [
        'v' => 1,
        'model' => 'opt_in',
        'privacySignal' => true,
        'ui' => ['modules' => ['banner' => 'https://shop.example/static/v1/banner.js'], 'trigger' => 'link'],
    ];

    /** @var ConsentSettingsFake */
    private ConsentSettingsFake $settings;

    protected function setUp(): void
    {
        $this->settings = new ConsentSettingsFake();
    }

    public function testASettingTheDocumentCarriesChangesTheFingerprint(): void
    {
        $before = $this->fingerprint();
        $this->document['privacySignal'] = false;

        self::assertNotSame($before, $this->fingerprint());
    }

    public function testTheEnabledSettingChangesTheFingerprint(): void
    {
        $before = $this->fingerprint();
        $this->settings->enabled = false;

        self::assertNotSame($before, $this->fingerprint());
    }

    public function testASettingTheDocumentDoesNotCarryLeavesTheFingerprint(): void
    {
        $before = $this->fingerprint();
        $this->settings->lifetime = 86400;

        self::assertSame($before, $this->fingerprint());
    }

    public function testTheAddressesOfStaticFilesLeaveTheFingerprint(): void
    {
        $before = $this->fingerprint();
        $this->document['ui']['modules']['banner'] = 'https://shop.example/static/v2/banner.js';

        self::assertSame($before, $this->fingerprint());
        self::assertMatchesRegularExpression('/^[0-9a-f]{64}$/', $before);
    }

    private function fingerprint(): string
    {
        $document = new class ($this->document) implements SettingsDocumentInterface {
            /** @param array<string, mixed> $document */
            public function __construct(private readonly array $document)
            {
            }

            public function forStore(int $storeId): string
            {
                return (string) json_encode($this->document);
            }
        };

        return (new CheckFingerprint($document, $this->settings, new Json()))->of(1);
    }
}
