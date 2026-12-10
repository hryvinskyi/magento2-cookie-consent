<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Integration\Model\Client;

use Hryvinskyi\ClientAddress\Api\ClientAddressInterface;
use Hryvinskyi\ClientAddress\Model\ClientAddress;
use Hryvinskyi\CookieConsent\Model\Client\ClientFingerprint;
use Hryvinskyi\CookieConsent\Model\Client\ClientFingerprintInterface;
use Hryvinskyi\CookieConsent\Model\Config\RecordSettings;
use Laminas\Stdlib\Parameters;
use Laminas\Stdlib\ParametersInterface;
use Magento\Framework\App\RequestInterface;
use Magento\Framework\HTTP\PhpEnvironment\RemoteAddress;
use Magento\Store\Model\ScopeInterface;
use Magento\TestFramework\Fixture\Config;
use Magento\TestFramework\Helper\Bootstrap;
use Magento\TestFramework\ObjectManager;
use Magento\TestFramework\Request;
use PHPUnit\Framework\TestCase;

/**
 * The client fingerprint through the real container, the store's client-address reader and the platform's address
 * reader, for a request that carries an address and a user agent
 *
 * Each test gives the shared request a server array of its own and fresh address readers (the platform's reader
 * remembers the first address it read, and the store's client-address reader holds the platform's); both are put back
 * afterwards.
 */
class RequestFingerprintTest extends TestCase
{
    /**
     * @var ParametersInterface<string, mixed>|null the request's server array before the test
     */
    private ?ParametersInterface $server = null;

    protected function setUp(): void
    {
        $server = $this->request()->getServer();
        self::assertInstanceOf(ParametersInterface::class, $server);
        /** @var ParametersInterface<string, mixed> $server */
        $this->server = $server;
        $this->forgetAddressReaders();
    }

    protected function tearDown(): void
    {
        if ($this->server !== null) {
            $this->request()->setServer($this->server);
        }
        $this->forgetAddressReaders();
    }

    public function testTheAddressComesBackAnonymisedAndTheUserAgentCut(): void
    {
        $userAgent = "Mozilla/5.0\r\nX-Injected: yes " . str_repeat('é', 200);

        $fingerprint = $this->fingerprintOf(['REMOTE_ADDR' => '203.0.113.77', 'HTTP_USER_AGENT' => $userAgent]);

        self::assertSame('203.0.113.0', $fingerprint->getIp());
        $kept = $fingerprint->getUserAgent();
        self::assertLessThanOrEqual(255, strlen($kept));
        self::assertTrue(mb_check_encoding($kept, 'UTF-8'));
        self::assertStringStartsWith('Mozilla/5.0X-Injected: yes é', $kept);
        self::assertStringNotContainsString("\n", $kept);
    }

    public function testAnIpv6AddressKeepsItsFirst48Bits(): void
    {
        $fingerprint = $this->fingerprintOf(['REMOTE_ADDR' => '2001:db8:abcd:12::1']);

        self::assertSame('2001:db8:abcd::', $fingerprint->getIp());
        self::assertSame('', $fingerprint->getUserAgent());
    }

    public function testTwoCallersOfOneNetworkShareAnAddressButNotASubject(): void
    {
        $first = $this->fingerprintOf(['REMOTE_ADDR' => '203.0.113.77']);
        $second = $this->fingerprintOf(['REMOTE_ADDR' => '203.0.113.78']);
        $firstAgain = $this->fingerprintOf(['REMOTE_ADDR' => '203.0.113.77']);

        self::assertSame($first->getIp(), $second->getIp());
        self::assertNotSame($first->getThrottleSubject(), $second->getThrottleSubject());
        self::assertSame($first->getThrottleSubject(), $firstAgain->getThrottleSubject());
        self::assertStringNotContainsString('203.0.113', $first->getThrottleSubject());
        self::assertNotSame('', $first->getThrottleSubject());
    }

    public function testCallersInsideOneIpv6NetworkShareASubjectAndAnotherNetworkDoesNot(): void
    {
        $first = $this->fingerprintOf(['REMOTE_ADDR' => '2001:db8:abcd:12::1']);
        $sameNetwork = $this->fingerprintOf(['REMOTE_ADDR' => '2001:db8:abcd:12:aaaa:bbbb:cccc:dddd']);
        $otherNetwork = $this->fingerprintOf(['REMOTE_ADDR' => '2001:db8:abcd:13::1']);

        self::assertSame($first->getThrottleSubject(), $sameNetwork->getThrottleSubject());
        self::assertNotSame($first->getThrottleSubject(), $otherNetwork->getThrottleSubject());
        self::assertNotSame('', $first->getThrottleSubject());
    }

    #[Config(ClientAddress::XML_PATH_TRUSTED_HEADER, 'X-Real-IP')]
    public function testTheAddressInTheHeaderTheStoreTrustsIsSeenAndAForgedForwardedAddressIsNot(): void
    {
        $fingerprint = $this->fingerprintOf([
            'REMOTE_ADDR' => '10.0.0.1',
            'HTTP_X_FORWARDED_FOR' => '198.51.100.7, 10.0.0.1',
            'HTTP_X_REAL_IP' => '203.0.113.77',
        ]);
        $trusted = $this->fingerprintOf(['REMOTE_ADDR' => '10.0.0.1', 'HTTP_X_REAL_IP' => '203.0.113.77']);

        self::assertSame('203.0.113.0', $fingerprint->getIp());
        self::assertSame($trusted->getThrottleSubject(), $fingerprint->getThrottleSubject());
    }

    #[Config(RecordSettings::XML_PATH_ADDRESS_MODE, 'nothing', ScopeInterface::SCOPE_STORE, 'default')]
    public function testWhenTheStoreKeepsNoAddressTheAddressIsNull(): void
    {
        $fingerprint = $this->fingerprintOf(['REMOTE_ADDR' => '203.0.113.77', 'HTTP_USER_AGENT' => 'Agent']);

        self::assertNull($fingerprint->getIp());
        self::assertSame('Agent', $fingerprint->getUserAgent());
        self::assertNotSame('', $fingerprint->getThrottleSubject(), 'The throttle still tells callers apart.');
    }

    public function testARequestWithoutAnAddressHasNeitherAddressNorSubject(): void
    {
        $fingerprint = $this->fingerprintOf([]);

        self::assertNull($fingerprint->getIp());
        self::assertSame('', $fingerprint->getThrottleSubject());
    }

    /**
     * The fingerprint of the shared request with this server array, read by a fresh fingerprint and address readers
     *
     * @param array<string, string> $server
     * @return ClientFingerprint
     */
    private function fingerprintOf(array $server): ClientFingerprint
    {
        $this->request()->setServer(new Parameters($server));
        $this->forgetAddressReaders();
        $fingerprints = $this->objectManager()->create(ClientFingerprintInterface::class);
        self::assertInstanceOf(ClientFingerprintInterface::class, $fingerprints);

        return $fingerprints->current();
    }

    /**
     * Drop the shared address readers, so the next fingerprint reads the request it is given
     *
     * @return void
     */
    private function forgetAddressReaders(): void
    {
        $this->objectManager()->removeSharedInstance(RemoteAddress::class);
        $this->objectManager()->removeSharedInstance(ClientAddressInterface::class, true);
    }

    private function request(): Request
    {
        $request = $this->objectManager()->get(RequestInterface::class);
        self::assertInstanceOf(Request::class, $request);

        return $request;
    }

    private function objectManager(): ObjectManager
    {
        $objectManager = Bootstrap::getObjectManager();
        self::assertInstanceOf(ObjectManager::class, $objectManager);

        return $objectManager;
    }
}
