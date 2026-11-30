<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Unit\Model\TestMode;

use Hryvinskyi\CookieConsent\Model\Config\TestModeSettings;
use Hryvinskyi\CookieConsent\Model\Cookie\ConsentCookieNames;
use Hryvinskyi\CookieConsent\Model\Cookie\CookieAttributes;
use Hryvinskyi\CookieConsent\Model\Cookie\CookieNameGrammar;
use Hryvinskyi\CookieConsent\Model\Request\TestModeRequestInterface;
use Hryvinskyi\CookieConsent\Model\TestMode\TestMarker;
use Hryvinskyi\CookieConsent\Test\Unit\Fake\LoggerFake;
use Hryvinskyi\CookieConsent\Test\Unit\Fake\RequestFake;
use Hryvinskyi\CookieConsent\Test\Unit\Fake\ScopeConfigFake;
use Hryvinskyi\CookieConsent\Test\Unit\Model\Runtime\Fake\CookieAttributesFake;
use Magento\Framework\Exception\InputException;
use Magento\Framework\ObjectManagerInterface;
use Magento\Framework\Phrase;
use Magento\Framework\Stdlib\Cookie\CookieMetadata;
use Magento\Framework\Stdlib\Cookie\CookieMetadataFactory;
use Magento\Framework\Stdlib\Cookie\PublicCookieMetadata;
use Magento\Framework\Stdlib\Cookie\SensitiveCookieMetadata;
use Magento\Framework\Stdlib\CookieManagerInterface;
use PHPUnit\Framework\TestCase;
use Psr\Log\LogLevel;

/**
 * The marker is written on entering and removed on leaving, only when that changes something, with the store's
 * domain and `Secure` setting, path `/`, `SameSite=Lax`, HttpOnly and no expiry; with test mode off nothing is
 * written whatever the request says, and a cookie that cannot be written is logged, never thrown
 */
class TestMarkerTest extends TestCase
{
    private const MARKER = 'hryvinskyi_cookie_consent_test_mode';

    /**
     * @var list<array{0: string, 1: string, 2: string|null, 3: array<mixed>}>
     */
    private array $writes = [];

    /**
     * @var \Exception|null
     */
    private ?\Exception $failure = null;

    /**
     * @var LoggerFake
     */
    private LoggerFake $logger;

    protected function setUp(): void
    {
        $this->writes = [];
        $this->failure = null;
        $this->logger = new LoggerFake();
    }

    public function testEnteringWritesTheMarkerAsASessionCookieWithTheStoresScope(): void
    {
        $this->marker(true, enter: true)->apply();

        self::assertCount(1, $this->writes);
        [$operation, $name, $value, $metadata] = $this->writes[0];
        self::assertSame('set', $operation);
        self::assertSame(self::MARKER, $name);
        self::assertSame('1', $value);
        self::assertSame('/', $metadata[CookieMetadata::KEY_PATH] ?? null);
        self::assertSame('.example.test', $metadata[CookieMetadata::KEY_DOMAIN] ?? null);
        self::assertTrue($metadata[CookieMetadata::KEY_SECURE] ?? null);
        self::assertTrue($metadata[CookieMetadata::KEY_HTTP_ONLY] ?? null);
        self::assertSame('Lax', $metadata[CookieMetadata::KEY_SAME_SITE] ?? null);
        self::assertArrayNotHasKey(PublicCookieMetadata::KEY_DURATION, $metadata, 'A session cookie.');
    }

    public function testEnteringWithTheMarkerAlreadyThereWritesNothing(): void
    {
        $this->marker(true, enter: true, marker: true)->apply();

        self::assertSame([], $this->writes);
    }

    public function testLeavingRemovesTheMarkerFromItsPathAndDomain(): void
    {
        $this->marker(true, leave: true, marker: true)->apply();

        self::assertCount(1, $this->writes);
        [$operation, $name, , $metadata] = $this->writes[0];
        self::assertSame('delete', $operation);
        self::assertSame(self::MARKER, $name);
        self::assertSame('/', $metadata[CookieMetadata::KEY_PATH] ?? null);
        self::assertSame('.example.test', $metadata[CookieMetadata::KEY_DOMAIN] ?? null);
    }

    public function testLeavingWithoutTheMarkerWritesNothing(): void
    {
        $this->marker(true, leave: true)->apply();

        self::assertSame([], $this->writes);
    }

    public function testARequestThatNeitherEntersNorLeavesWritesNothing(): void
    {
        $this->marker(true, marker: true)->apply();
        $this->marker(true)->apply();

        self::assertSame([], $this->writes);
    }

    public function testWithTestModeOffNothingIsWrittenWhateverTheRequestSays(): void
    {
        $this->marker(false, enter: true)->apply();
        $this->marker(false, leave: true, marker: true)->apply();

        self::assertSame([], $this->writes);
    }

    public function testAMarkerThatCannotBeWrittenIsLoggedAndNotThrown(): void
    {
        $this->failure = new InputException(new Phrase('Cookie name is not valid.'));

        $this->marker(true, enter: true)->apply();

        self::assertCount(1, $this->logger->records);
        self::assertSame(LogLevel::WARNING, $this->logger->records[0]['level']);
    }

    private function marker(bool $testMode, bool $enter = false, bool $leave = false, bool $marker = false): TestMarker
    {
        $request = new class ($enter, $leave, $marker) implements TestModeRequestInterface {
            public function __construct(
                private readonly bool $enter,
                private readonly bool $leave,
                private readonly bool $marker
            ) {
            }

            public function asksToEnter(): bool
            {
                return $this->enter;
            }

            public function asksToLeave(): bool
            {
                return $this->leave;
            }

            public function carriesMarker(): bool
            {
                return $this->marker;
            }
        };
        $objectManager = $this->createMock(ObjectManagerInterface::class);
        $objectManager->method('create')->willReturnCallback(
            static function (string $type, array $arguments = []): CookieMetadata {
                $metadata = $arguments['metadata'] ?? [];
                $metadata = is_array($metadata) ? $metadata : [];

                return $type === PublicCookieMetadata::class
                    ? new PublicCookieMetadata($metadata)
                    : new CookieMetadata($metadata);
            }
        );

        return new TestMarker(
            new TestModeSettings(new ScopeConfigFake([TestModeSettings::XML_PATH_TEST_MODE => $testMode ? '1' : '0'])),
            $request,
            new ConsentCookieNames(new ScopeConfigFake(), new CookieNameGrammar()),
            new CookieAttributesFake(new CookieAttributes('ignored', '/shop/', '.example.test', true, 'Lax')),
            new RequestFake(1),
            $this->cookies(),
            new CookieMetadataFactory($objectManager),
            $this->logger
        );
    }

    private function cookies(): CookieManagerInterface
    {
        $test = $this;

        return new class ($test) implements CookieManagerInterface {
            public function __construct(private readonly TestMarkerTest $test)
            {
            }

            /**
             * @param string $name
             * @param string|null $default
             * @return string|null
             */
            public function getCookie($name, $default = null)
            {
                return $default;
            }

            /**
             * @param string $name
             * @param string $value
             * @param SensitiveCookieMetadata|null $metadata
             * @return void
             */
            public function setSensitiveCookie($name, $value, ?SensitiveCookieMetadata $metadata = null)
            {
                throw new \LogicException('The marker is written with public metadata.');
            }

            /**
             * @param string $name
             * @param string $value
             * @param PublicCookieMetadata|null $metadata
             * @return void
             */
            public function setPublicCookie($name, $value, ?PublicCookieMetadata $metadata = null)
            {
                $this->test->record('set', (string) $name, (string) $value, $metadata);
            }

            /**
             * @param string $name
             * @param CookieMetadata|null $metadata
             * @return void
             */
            public function deleteCookie($name, ?CookieMetadata $metadata = null)
            {
                $this->test->record('delete', (string) $name, null, $metadata);
            }
        };
    }

    /**
     * Record a write the marker made; throw the failure a test planted instead
     *
     * @param string $operation
     * @param string $name
     * @param string|null $value
     * @param CookieMetadata|null $metadata
     * @return void
     * @throws \Exception
     */
    public function record(string $operation, string $name, ?string $value, ?CookieMetadata $metadata): void
    {
        if ($this->failure !== null) {
            throw $this->failure;
        }
        $this->writes[] = [$operation, $name, $value, $metadata === null ? [] : $metadata->__toArray()];
    }
}
