<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Integration\Webapi\Fixture;

use Hryvinskyi\CookieConsent\Model\Client\ClientFingerprintInterface;
use Hryvinskyi\CookieConsent\Model\Client\ClientThrottle;
use Hryvinskyi\RateLimit\Api\RateLimiterInterface;
use Hryvinskyi\RateLimit\Model\CacheRateLimiter;
use Laminas\Http\Headers;
use Laminas\Stdlib\ParametersInterface;
use Magento\Framework\App\CacheInterface;
use Magento\Framework\App\Request\Http as HttpRequest;
use Magento\Framework\App\RequestInterface;
use Magento\Framework\HTTP\PhpEnvironment\RemoteAddress;
use Magento\Framework\Webapi\Exception as WebapiException;
use Magento\Framework\Webapi\Rest\Request as RestRequest;
use Magento\Framework\Webapi\Rest\Response as RestResponse;
use Magento\TestFramework\Helper\Bootstrap;
use Magento\Webapi\Controller\Rest;
use Magento\Webapi\Controller\Rest\InputParamsResolver;
use PHPUnit\Framework\Assert;

/**
 * Sends requests to an anonymous endpoint of a store through the platform's own REST front controller, the way a
 * web server would; one subclass for each endpoint, which names its path and its default caller
 *
 * The controller reads only the path from the request it is handed; its router, input processor and request
 * processors read the shared REST request, so the method, body and headers go there. That request parses its body
 * once and keeps it, and the input resolver keeps the first route it matched, so the client makes both forget
 * before each send, as a new request would. The caller's address and user agent go on the application request,
 * which the platform's address reader and the fingerprint read; the address reader keeps the address it read, so
 * it is made to read again. The shared response is cleared of its status, headers and body before each send; the
 * errors a response collected cannot be cleared, so a request the endpoint refuses is the last of its test.
 *
 * Every throttle counter a send can have made is removed by {@see self::forget()}, which also puts the application
 * request's server values back.
 */
abstract class AnonymousRestClient
{
    public const USER_AGENT = 'Integration agent';

    /**
     * The application request's server values before the first send
     *
     * @var ParametersInterface<array-key, mixed>|null
     */
    private ?ParametersInterface $serverBefore = null;

    /**
     * The path of the endpoint, with the store code as its one `%s`
     *
     * @return string
     */
    abstract protected function path(): string;

    /**
     * The address of the endpoint's default caller
     *
     * @return string
     */
    abstract protected function defaultAddress(): string;

    /**
     * The throttle subject of the caller at the address, as the fingerprint makes it
     *
     * @param string|null $address the endpoint's default caller when null
     * @return string
     */
    public function subjectOf(?string $address = null): string
    {
        $this->callFrom($address ?? $this->defaultAddress(), self::USER_AGENT);
        $fingerprints = Bootstrap::getObjectManager()->create(ClientFingerprintInterface::class);
        Assert::assertInstanceOf(ClientFingerprintInterface::class, $fingerprints);
        $subject = $fingerprints->current()->getThrottleSubject();
        self::service(RemoteAddress::class)->_resetState();

        return $subject;
    }

    /**
     * Whether the subject has been counted in the bucket in the current window
     *
     * The limiter keeps its counters private, so the question is put to it as a caller would: a caller within a
     * limit of one has not been counted yet. Asking counts the subject once when it was not counted, which
     * {@see self::forget()} removes.
     *
     * @param string $bucket
     * @param string $subject
     * @return bool
     */
    public function isCounted(string $bucket, string $subject): bool
    {
        return !self::service(RateLimiterInterface::class)->hit($bucket, $subject, 1, ClientThrottle::WINDOW_SECONDS);
    }

    /**
     * Remove every throttle counter and put the request's server values back
     *
     * @return void
     */
    public function forget(): void
    {
        self::service(CacheInterface::class)->clean([CacheRateLimiter::CACHE_TAG]);
        if ($this->serverBefore !== null) {
            $this->applicationRequest()->setServer($this->serverBefore);
        }
        self::service(RemoteAddress::class)->_resetState();
    }

    /**
     * Make the platform match the route of the next request again
     *
     * The input resolver the REST front controller shares keeps the first route it matched for the life of the
     * application, so without this a second endpoint called in the same test would be answered by the first one's
     * service. Every send calls it; a test calls it before it sends to another endpoint.
     *
     * @return void
     */
    public function forgetMatchedRoute(): void
    {
        (new \ReflectionProperty(InputParamsResolver::class, 'route'))
            ->setValue(self::service(InputParamsResolver::class), null);
    }

    /**
     * The status the response is sent with: the refusal's when the request was refused
     *
     * @param RestResponse $response
     * @return int
     */
    public function statusOf(RestResponse $response): int
    {
        $refusal = $response->getException()[0] ?? null;
        if ($refusal instanceof WebapiException) {
            return $refusal->getHttpCode();
        }
        Assert::assertFalse($response->isException(), 'Only web API errors reach the response.');

        return (int) $response->getHttpResponseCode();
    }

    /**
     * The message of the refusal the response carries
     *
     * @param RestResponse $response
     * @return string
     */
    public function messageOf(RestResponse $response): string
    {
        $refusal = $response->getException()[0] ?? null;
        Assert::assertInstanceOf(WebapiException::class, $refusal);

        return $refusal->getMessage();
    }

    /**
     * POST a body to the endpoint of a store, from a caller
     *
     * @param string $storeCode
     * @param string $body
     * @param string $address
     * @param string $userAgent
     * @return RestResponse
     */
    protected function send(string $storeCode, string $body, string $address, string $userAgent): RestResponse
    {
        $path = sprintf($this->path(), $storeCode);
        $this->callFrom($address, $userAgent);

        $restRequest = self::service(RestRequest::class);
        $restRequest->setMethod(HttpRequest::METHOD_POST);
        $restRequest->setContent($body);
        (new \ReflectionProperty(RestRequest::class, '_bodyParams'))->setValue($restRequest, null);
        $restHeaders = $restRequest->getHeaders();
        Assert::assertInstanceOf(Headers::class, $restHeaders);
        $restHeaders->clearHeaders();
        $restHeaders->addHeaderLine('Content-Type', 'application/json');
        $restHeaders->addHeaderLine('Accept', 'application/json');

        $this->forgetMatchedRoute();
        $this->clearResponse();

        $request = Bootstrap::getObjectManager()->create(HttpRequest::class);
        Assert::assertInstanceOf(HttpRequest::class, $request);
        $request->setRequestUri($path);
        $request->setPathInfo($path);
        $request->setUri('http://localhost' . $path);
        $request->setMethod(HttpRequest::METHOD_POST);

        $answer = self::service(Rest::class)->dispatch($request);
        Assert::assertInstanceOf(RestResponse::class, $answer);

        return $answer;
    }

    /**
     * Make the next request come from this address and user agent
     *
     * @param string $address
     * @param string $userAgent
     * @return void
     */
    private function callFrom(string $address, string $userAgent): void
    {
        $request = $this->applicationRequest();
        if ($this->serverBefore === null) {
            $current = $request->getServer();
            Assert::assertInstanceOf(ParametersInterface::class, $current);
            $this->serverBefore = clone $current;
        }
        $server = clone $this->serverBefore;
        $server->set('REMOTE_ADDR', $address);
        $server->set('HTTP_USER_AGENT', $userAgent);
        $request->setServer($server);
        self::service(RemoteAddress::class)->_resetState();
    }

    /**
     * Clear what the previous request left on the shared response: status, headers and body
     *
     * @return void
     */
    private function clearResponse(): void
    {
        $response = self::service(RestResponse::class);
        $response->setHttpResponseCode(200);
        $response->clearHeaders();
        $response->setBody('');
    }

    /**
     * The shared application request, which the address reader and the fingerprint read
     *
     * @return HttpRequest
     */
    private function applicationRequest(): HttpRequest
    {
        $request = self::service(RequestInterface::class);
        Assert::assertInstanceOf(HttpRequest::class, $request);

        return $request;
    }

    /**
     * A shared instance from the container of the current area, of the class asked for
     *
     * @template T of object
     * @param class-string<T> $class
     * @return T
     */
    private static function service(string $class): object
    {
        $service = Bootstrap::getObjectManager()->get($class);
        Assert::assertInstanceOf($class, $service);

        return $service;
    }
}
