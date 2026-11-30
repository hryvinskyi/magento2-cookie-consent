<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Integration\Webapi;

use Hryvinskyi\CookieConsent\Test\Integration\Webapi\Fixture\AnonymousRestClient;
use Magento\Framework\Webapi\Rest\Response as RestResponse;

/**
 * Sends browser reports to the observations endpoint, anonymously
 *
 * Everything the clients of the anonymous endpoints share is in {@see AnonymousRestClient}.
 */
class ObservationsEndpointClient extends AnonymousRestClient
{
    public const ADDRESS = '203.0.113.77';

    private const PATH = '/rest/%s/V1/cookie-consent/observations';

    /**
     * POST a JSON body to the endpoint of a store, from a caller
     *
     * @param string $storeCode
     * @param array<string, mixed> $body
     * @param string $address
     * @return RestResponse
     */
    public function post(string $storeCode, array $body, string $address = self::ADDRESS): RestResponse
    {
        return $this->send($storeCode, json_encode($body, JSON_THROW_ON_ERROR), $address, self::USER_AGENT);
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
