<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Unit\Model\Check\Fetch;

use Hryvinskyi\CookieConsent\Model\Check\AddressParts;
use Hryvinskyi\CookieConsent\Model\Check\Fetch\HttpStorefrontFetcher;
use Hryvinskyi\CookieConsent\Model\Check\ReportReader;
use Hryvinskyi\CookieConsent\Test\Unit\Model\Check\Fake\StorefrontFake;
use Magento\Framework\HTTP\Client\Curl;
use Magento\Framework\HTTP\ClientFactory;
use Magento\Framework\Shell;
use Magento\Framework\Shell\CommandRenderer;
use PHPUnit\Framework\TestCase;

/**
 * The fetcher against a storefront on the loopback interface, served by PHP's built-in server: the store's own
 * address only, no redirect followed, no cookie sent, and the size and time limits
 */
class HttpStorefrontFetcherTest extends TestCase
{
    /** @var int the loopback server's process id; 0 while none runs */
    private static int $pid = 0;

    /** @var int the loopback server's port */
    private static int $port = 0;

    public static function setUpBeforeClass(): void
    {
        $socket = stream_socket_server('tcp://127.0.0.1:0');
        self::assertNotFalse($socket);
        $name = (string) stream_socket_get_name($socket, false);
        fclose($socket);
        self::$port = (int) substr($name, (int) strrpos($name, ':') + 1);
        self::$pid = (int) self::shell()->execute(
            '%s -S %s %s > /dev/null 2>&1 & echo $!',
            [PHP_BINARY, '127.0.0.1:' . self::$port, __DIR__ . '/_files/loopback-router.php']
        );
        for ($attempt = 0; $attempt < 50; $attempt++) {
            try {
                (new Curl())->get('http://127.0.0.1:' . self::$port . '/elsewhere');

                return;
            } catch (\Exception) {
                usleep(100000);
            }
        }
        self::fail('The loopback storefront did not start.');
    }

    public static function tearDownAfterClass(): void
    {
        if (self::$pid > 0) {
            self::shell()->execute('kill %s', [(string) self::$pid]);
            self::$pid = 0;
        }
    }

    public function testAPageIsFetchedInTestModeWithoutCookiesAndItsCookieNamesKept(): void
    {
        $page = $this->fetcher()->fetch(1, '/page');

        self::assertTrue($page['reached']);
        self::assertSame(200, $page['status']);
        self::assertStringContainsString('query=consent_test=1', $page['body']);
        self::assertStringContainsString('cookie=none', $page['body']);
        self::assertSame(
            [['name' => '_srv_id', 'http_only' => true], ['name' => '_plain', 'http_only' => false]],
            $page['cookies']
        );
        self::assertStringNotContainsString('abc', (string) json_encode($page['cookies']));
    }

    public function testAStoreViewSharingItsWebsitesAddressIsFetchedWithTheStoreParameter(): void
    {
        $page = $this->fetcher(storefront: new StorefrontFake(
            'http://127.0.0.1:' . self::$port . '/',
            [1 => 'default', 2 => 'second'],
            [2]
        ))->fetch(2, '/page');

        self::assertTrue($page['reached']);
        self::assertStringContainsString('query=consent_test=1&amp;___store=second', $page['body']);
    }

    public function testARedirectIsNotFollowedAndIsKeptWithoutItsQuery(): void
    {
        $page = $this->fetcher()->fetch(1, '/redirect');

        self::assertTrue($page['reached']);
        self::assertSame(302, $page['status']);
        self::assertSame('/elsewhere', $page['redirect']);
        self::assertStringNotContainsString('followed', $page['body']);
    }

    public function testTheBodyIsReadUpToTheSizeLimit(): void
    {
        $page = $this->fetcher(10, 1048576)->fetch(1, '/big');

        self::assertTrue($page['reached']);
        self::assertSame(1048576, strlen($page['body']));
    }

    public function testAPageSlowerThanTheTimeLimitIsNotReached(): void
    {
        $started = microtime(true);
        $page = $this->fetcher(1)->fetch(1, '/slow');

        self::assertFalse($page['reached']);
        self::assertSame('unreachable', $page['reason']);
        self::assertLessThan(3.5, microtime(true) - $started);
    }

    public function testAPathThatLeavesTheStoresOriginIsRefusedBeforeAnyConnection(): void
    {
        $factory = $this->createMock(ClientFactory::class);
        $factory->expects(self::never())->method('create');
        $fetcher = new HttpStorefrontFetcher(
            $factory,
            $this->storefront(),
            new ReportReader(new AddressParts()),
            new AddressParts()
        );

        foreach (['//evil.example/page', 'https://evil.example/page', 'page', '/page?x=1'] as $path) {
            $page = $fetcher->fetch(1, $path);
            self::assertFalse($page['reached'], $path);
            self::assertSame('refused', $page['reason'], $path);
        }
        self::assertSame('refused', $fetcher->fetch(2, '/page')['reason']);
    }

    /**
     * The fetcher over a real client
     *
     * @param int $timeout seconds
     * @param int $maxBytes
     * @param StorefrontFake|null $storefront the store views; the loopback server's single one when null
     * @return HttpStorefrontFetcher
     */
    private function fetcher(
        int $timeout = 10,
        int $maxBytes = 2097152,
        ?StorefrontFake $storefront = null
    ): HttpStorefrontFetcher {
        $factory = $this->createMock(ClientFactory::class);
        $factory->method('create')->willReturnCallback(static fn (): Curl => new Curl());

        return new HttpStorefrontFetcher(
            $factory,
            $storefront ?? $this->storefront(),
            new ReportReader(new AddressParts()),
            new AddressParts(),
            1,
            $timeout,
            $maxBytes
        );
    }

    /**
     * The platform's shell, which starts and stops the loopback server
     *
     * @return Shell
     */
    private static function shell(): Shell
    {
        return new Shell(new CommandRenderer());
    }

    /**
     * The store whose secure base address is the loopback server
     *
     * @return StorefrontFake
     */
    private function storefront(): StorefrontFake
    {
        return new StorefrontFake('http://127.0.0.1:' . self::$port . '/', [1 => 'default']);
    }
}
