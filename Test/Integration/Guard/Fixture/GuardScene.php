<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Integration\Guard\Fixture;

use Hryvinskyi\CookieConsent\Api\ConsentCookieCodecInterface;
use Hryvinskyi\CookieConsent\Api\ConsentStateFactoryInterface;
use Hryvinskyi\CookieConsent\Api\Data\DecisionMethod;
use Hryvinskyi\CookieConsent\Api\Data\ObservationInterface;
use Hryvinskyi\CookieConsent\Api\Data\StorageKind;
use Hryvinskyi\CookieConsent\Api\ObservationRepositoryInterface;
use Hryvinskyi\CookieConsent\Api\PolicyRevisionInterface;
use Hryvinskyi\CookieConsent\Api\VisitorConsentInterface;
use Hryvinskyi\CookieConsent\Model\Guard\CookieGuard;
use Hryvinskyi\CookieConsent\Model\Tracker\DeclaredMatcher;
use Hryvinskyi\CookieConsent\Model\Observation\KnownNames;
use Hryvinskyi\CookieConsent\Model\Policy\StorefrontPolicy;
use Hryvinskyi\CookieConsent\Model\Policy\VisitorConsent;
use Hryvinskyi\CookieConsent\Model\ResourceModel\Observation as ObservationResource;
use Magento\Framework\App\ResourceConnection;
use Magento\Framework\ObjectManager\ResetAfterRequestInterface;
use Magento\Framework\Session\Config\ConfigInterface as SessionConfigInterface;
use Magento\Framework\Stdlib\CookieManagerInterface;
use Magento\TestFramework\Helper\Bootstrap;
use PHPUnit\Framework\Assert;

/**
 * What a cookie-guard test sets up and takes down: the visitor's consent cookie, the request's cookies, the readers
 * that keep what they read for a request, and the observations the test's names caused
 *
 * The sandbox's cookie manager writes a cookie into the request's cookies instead of sending a header, so a cookie
 * is "written" when it is there afterwards with the value written. Every name a test writes carries the prefix, so
 * the observations a test caused are found and removed by it. The request's cookies are put back as they were
 * before the scene was set up.
 */
class GuardScene
{
    public const PREFIX = 'guard_test_';
    public const VALUE = 'written-by-the-guard-test';

    private const CONSENT_ID = '7c1e2d3f-4a5b-4c6d-8e7f-9a0b1c2d3e4f';

    /** The readers of this module that keep what they read until the request ends */
    private const REQUEST_MEMORIES = [
        VisitorConsent::class,
        StorefrontPolicy::class,
        DeclaredMatcher::class,
        KnownNames::class,
        CookieGuard::class,
    ];

    /**
     * The request's cookies before the scene was set up
     *
     * @var array<mixed>
     */
    private array $cookiesBefore;

    public function __construct()
    {
        $this->cookiesBefore = $_COOKIE;
    }

    /**
     * Put the request's cookies back as they were
     *
     * @return void
     */
    public function restoreCookies(): void
    {
        $_COOKIE = $this->cookiesBefore;
    }

    /**
     * Give the request a consent cookie decided a minute ago under the current revision
     *
     * @param DecisionMethod $method
     * @param list<string> $codes
     * @return void
     */
    public function consent(DecisionMethod $method, array $codes): void
    {
        $state = self::service(ConsentStateFactoryInterface::class)->decided(
            self::CONSENT_ID,
            self::service(PolicyRevisionInterface::class)->current(),
            time() - 60,
            $method,
            $codes
        );
        $_COOKIE[VisitorConsentInterface::COOKIE_NAME] = self::service(ConsentCookieCodecInterface::class)
            ->encode($state);
    }

    /**
     * Give the request a consent cookie that refused every optional category
     *
     * @return void
     */
    public function refuseEverything(): void
    {
        $this->consent(DecisionMethod::RejectAll, ['necessary']);
    }

    /**
     * Start what the next request would start from: no reader keeps what it read for the last one
     *
     * @return void
     */
    public function newRequest(): void
    {
        foreach (self::REQUEST_MEMORIES as $class) {
            $reader = Bootstrap::getObjectManager()->get($class);
            Assert::assertInstanceOf(ResetAfterRequestInterface::class, $reader);
            $reader->_resetState();
        }
    }

    /**
     * Write a cookie through the container's cookie manager, as storefront code does
     *
     * @param string $name
     * @return void
     */
    public function write(string $name): void
    {
        unset($_COOKIE[$name]);
        self::service(CookieManagerInterface::class)->setPublicCookie($name, self::VALUE);
    }

    /**
     * Whether a cookie of this name was written with the test's value
     *
     * @param string $name
     * @return bool
     */
    public function written(string $name): bool
    {
        return ($_COOKIE[$name] ?? null) === self::VALUE;
    }

    /**
     * The session cookie's name, as the platform's session configuration has it
     *
     * @return string
     */
    public function sessionName(): string
    {
        $name = self::service(SessionConfigInterface::class)->getName();
        Assert::assertNotSame('', $name, 'The session configuration names no session cookie.');

        return $name;
    }

    /**
     * The observation the inbox holds for a cookie name, if any
     *
     * @param string $name
     * @return ObservationInterface|null
     */
    public function observation(string $name): ?ObservationInterface
    {
        return self::service(ObservationRepositoryInterface::class)->find(StorageKind::Cookie, $name);
    }

    /**
     * Remove every observation whose name carries the test prefix
     *
     * @return void
     */
    public function removeObservations(): void
    {
        $resource = self::service(ResourceConnection::class);
        $connection = $resource->getConnection();
        $connection->delete(
            $resource->getTableName(ObservationResource::TABLE),
            [ObservationResource::NAME . ' LIKE ?' => self::PREFIX . '%']
        );
    }

    /**
     * The default connection's query profiler
     *
     * @return \Zend_Db_Profiler
     */
    public function profiler(): \Zend_Db_Profiler
    {
        $connection = self::service(ResourceConnection::class)->getConnection();
        Assert::assertInstanceOf(\Zend_Db_Adapter_Abstract::class, $connection);

        return $connection->getProfiler();
    }

    /**
     * How many queries the default connection runs for the given work
     *
     * @param callable(): void $work
     * @return int
     */
    public function queriesOf(callable $work): int
    {
        $profiler = $this->profiler();
        $profiler->clear();
        $profiler->setEnabled(true);
        try {
            $work();
        } finally {
            $profiler->setEnabled(false);
        }
        $count = $profiler->getTotalNumQueries();
        $profiler->clear();

        return $count;
    }

    /**
     * A shared instance from the container of the current area, of the type asked for
     *
     * @template T of object
     * @param class-string<T> $type
     * @return T
     */
    public static function service(string $type): object
    {
        $service = Bootstrap::getObjectManager()->get($type);
        Assert::assertInstanceOf($type, $service);

        return $service;
    }
}
