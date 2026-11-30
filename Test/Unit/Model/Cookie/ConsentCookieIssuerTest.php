<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Unit\Model\Cookie;

use Hryvinskyi\CookieConsent\Api\Data\ConsentStateInterface;
use Hryvinskyi\CookieConsent\Api\Data\DecisionMethod;
use Hryvinskyi\CookieConsent\Model\Consent\ConsentCookieCodec;
use Hryvinskyi\CookieConsent\Model\Cookie\ConsentCookieIssuer;
use Hryvinskyi\CookieConsent\Model\Cookie\CookieAttributes;
use Hryvinskyi\CookieConsent\Test\Unit\Fake\ConsentStateFactoryFake;
use Hryvinskyi\CookieConsent\Test\Unit\Fake\LoggerFake;
use Hryvinskyi\CookieConsent\Test\Unit\Fake\RequestFake;
use Hryvinskyi\CookieConsent\Test\Unit\Model\Cookie\Fake\CookieManagerFake;
use Hryvinskyi\CookieConsent\Test\Unit\Model\Runtime\Fake\CookieAttributesFake;
use Magento\Framework\Exception\InputException;
use Magento\Framework\ObjectManagerInterface;
use Magento\Framework\Phrase;
use Magento\Framework\Stdlib\Cookie\CookieMetadataFactory;
use Magento\Framework\Stdlib\Cookie\FailureToSendException;
use Magento\Framework\Stdlib\Cookie\PublicCookieMetadata;
use PHPUnit\Framework\TestCase;

/**
 * Setting the consent cookie again from the server: only over the same consent, with the server's spelling of the
 * state, the store's attributes and the absolute expiry
 */
class ConsentCookieIssuerTest extends TestCase
{
    private const STORE = 1;
    private const ID = '3f2b8a5e-9c1d-4e7a-b1f0-2d6c8e4a7b90';
    private const OTHER_ID = '7c9e6679-7425-40de-944b-e07fc1f90ae7';
    private const DECIDED_AT = 1794528000;
    private const LIFETIME = 15552000;
    private const NAME = 'hryvinskyi_cookie_consent';

    /**
     * @var RequestFake
     */
    private RequestFake $request;
    /**
     * @var CookieManagerFake
     */
    private CookieManagerFake $cookies;
    /**
     * @var LoggerFake
     */
    private LoggerFake $logger;
    /**
     * @var ConsentCookieCodec
     */
    private ConsentCookieCodec $codec;

    protected function setUp(): void
    {
        $this->request = new RequestFake(self::STORE, null, false, self::DECIDED_AT + 3600);
        $this->cookies = new CookieManagerFake();
        $this->logger = new LoggerFake();
        $this->codec = new ConsentCookieCodec(new ConsentStateFactoryFake());
    }

    public function testOverTheSameConsentTheCookieIsSetToTheServersValueUntilTheAbsoluteExpiry(): void
    {
        $this->request->cookie = $this->codec->encode($this->state(self::ID, ['necessary', 'statistics']));
        $redecided = $this->state(self::ID, ['necessary', 'statistics']);

        self::assertTrue($this->issuer()->reissue(self::STORE, $redecided, self::LIFETIME));

        self::assertCount(1, $this->cookies->set);
        $set = $this->cookies->set[0];
        self::assertSame(self::NAME, $set['name']);
        self::assertSame($this->codec->encode($redecided), $set['value']);
        self::assertSame(
            [
                'duration' => self::DECIDED_AT + self::LIFETIME - $this->request->now,
                'path' => '/shop/',
                'domain' => '.example.test',
                'secure' => true,
                'http_only' => false,
                'samesite' => 'Lax',
            ],
            $this->sorted($set['metadata'])
        );
    }

    public function testTheValueIsTheServersEvenWhenTheRequestsCookieSaysOtherwise(): void
    {
        $this->request->cookie = $this->codec->encode($this->state(self::ID, ['necessary', 'marketing']));
        $redecided = $this->state(self::ID, ['necessary']);

        self::assertTrue($this->issuer()->reissue(self::STORE, $redecided, self::LIFETIME));

        self::assertSame($this->codec->encode($redecided), $this->cookies->set[0]['value']);
    }

    public function testTheExpiryIsTheSameMomentWhenTheCallComesLater(): void
    {
        $this->request->cookie = $this->codec->encode($this->state(self::ID, ['necessary']));
        $this->request->now = self::DECIDED_AT + 86400;

        $this->issuer()->reissue(self::STORE, $this->state(self::ID, ['necessary']), self::LIFETIME);

        $duration = $this->cookies->set[0]['metadata']['duration'] ?? null;
        self::assertIsInt($duration);
        self::assertSame(self::DECIDED_AT + self::LIFETIME, self::DECIDED_AT + 86400 + $duration);
    }

    public function testARequestWithoutAConsentCookieGetsNone(): void
    {
        self::assertFalse($this->issuer()->reissue(self::STORE, $this->state(self::ID, ['necessary']), self::LIFETIME));

        self::assertSame([], $this->cookies->set);
    }

    public function testARequestHoldingAnotherConsentKeepsIt(): void
    {
        $this->request->cookie = $this->codec->encode($this->state(self::OTHER_ID, ['necessary']));

        self::assertFalse($this->issuer()->reissue(self::STORE, $this->state(self::ID, ['necessary']), self::LIFETIME));

        self::assertSame([], $this->cookies->set);
    }

    public function testAMalformedCookieIsNotReplaced(): void
    {
        $this->request->cookie = '1.' . self::ID . '.7.not-a-time.custom.necessary';

        self::assertFalse($this->issuer()->reissue(self::STORE, $this->state(self::ID, ['necessary']), self::LIFETIME));

        self::assertSame([], $this->cookies->set);
    }

    public function testAConsentWhoseExpiryHasPassedIsNotSet(): void
    {
        $this->request->cookie = $this->codec->encode($this->state(self::ID, ['necessary']));
        $this->request->now = self::DECIDED_AT + self::LIFETIME;

        self::assertFalse($this->issuer()->reissue(self::STORE, $this->state(self::ID, ['necessary']), self::LIFETIME));

        self::assertSame([], $this->cookies->set);
    }

    public function testAnUndecidedStateIsNeverSet(): void
    {
        $this->request->cookie = $this->codec->encode($this->state(self::ID, ['necessary']));

        self::assertFalse(
            $this->issuer()->reissue(self::STORE, (new ConsentStateFactoryFake())->undecided(), self::LIFETIME)
        );

        self::assertSame([], $this->cookies->set);
    }

    public function testACookieTheManagerRefusesIsLoggedWithoutItsValueAndDoesNotFailTheCall(): void
    {
        $this->request->cookie = $this->codec->encode($this->state(self::ID, ['necessary']));
        $this->cookies->failure = new FailureToSendException(new Phrase('The cookie could not be sent.'));

        self::assertFalse($this->issuer()->reissue(self::STORE, $this->state(self::ID, ['necessary']), self::LIFETIME));

        self::assertCount(1, $this->logger->records);
        self::assertSame('warning', $this->logger->records[0]['level']);
        self::assertStringNotContainsString(self::ID, $this->logger->records[0]['message']);
        self::assertStringNotContainsString(self::ID, (string) json_encode($this->logger->records[0]['context']));
    }

    public function testAnyRefusalOfTheManagerIsTreatedAlike(): void
    {
        $this->request->cookie = $this->codec->encode($this->state(self::ID, ['necessary']));
        $this->cookies->failure = new InputException(new Phrase('Refused.'));

        self::assertFalse($this->issuer()->reissue(self::STORE, $this->state(self::ID, ['necessary']), self::LIFETIME));
    }

    /**
     * @param list<string> $codes
     */
    private function state(string $id, array $codes): ConsentStateInterface
    {
        return (new ConsentStateFactoryFake())->decided($id, 7, self::DECIDED_AT, DecisionMethod::Custom, $codes);
    }

    /**
     * @param array<mixed> $metadata
     * @return array<mixed>
     */
    private function sorted(array $metadata): array
    {
        $order = ['duration', 'path', 'domain', 'secure', 'http_only', 'samesite'];
        $sorted = [];
        foreach ($order as $key) {
            $sorted[$key] = $metadata[$key] ?? null;
        }
        self::assertSame([], array_diff_key($metadata, $sorted), 'No attribute beyond the six is set.');

        return $sorted;
    }

    private function issuer(): ConsentCookieIssuer
    {
        $objectManager = $this->createMock(ObjectManagerInterface::class);
        $objectManager->method('create')->willReturnCallback(
            static function (string $type, array $arguments = []): PublicCookieMetadata {
                $metadata = $arguments['metadata'] ?? [];

                return new PublicCookieMetadata(is_array($metadata) ? $metadata : []);
            }
        );

        return new ConsentCookieIssuer(
            $this->request,
            $this->codec,
            new CookieAttributesFake(new CookieAttributes(self::NAME, '/shop/', '.example.test', true, 'Lax')),
            $this->request,
            $this->cookies,
            new CookieMetadataFactory($objectManager),
            $this->logger
        );
    }
}
