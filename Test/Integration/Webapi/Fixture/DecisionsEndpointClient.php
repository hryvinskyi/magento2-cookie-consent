<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Integration\Webapi\Fixture;

use Magento\Framework\Webapi\Rest\Response as RestResponse;

/**
 * Sends decisions to the decisions endpoint, anonymously
 *
 * Everything the clients of the anonymous endpoints share is in {@see AnonymousRestClient}.
 */
class DecisionsEndpointClient extends AnonymousRestClient
{
    public const ADDRESS = '203.0.113.77';

    private const PATH = '/rest/%s/V1/cookie-consent/decisions';

    /**
     * POST a body to the endpoint of a store, from a caller
     *
     * @param string $storeCode
     * @param string $body
     * @param string $address
     * @param string $userAgent
     * @return RestResponse
     */
    public function post(
        string $storeCode,
        string $body,
        string $address = self::ADDRESS,
        string $userAgent = self::USER_AGENT
    ): RestResponse {
        return $this->send($storeCode, $body, $address, $userAgent);
    }

    /**
     * @inheritDoc
     */
    protected function path(): string
    {
        return self::PATH;
    }

    /**
     * @inheritDoc
     */
    protected function defaultAddress(): string
    {
        return self::ADDRESS;
    }
}
