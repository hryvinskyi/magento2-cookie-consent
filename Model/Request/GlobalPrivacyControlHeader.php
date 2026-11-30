<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Request;

use Magento\Framework\App\RequestInterface;
use Magento\Framework\HTTP\PhpEnvironment\Request as HttpRequest;

/**
 * The Global Privacy Control signal: the request header `Sec-GPC` with the value `1`
 *
 * Any other value, and a request that is not an HTTP request (the command line), carries no signal.
 */
class GlobalPrivacyControlHeader implements PrivacySignalInterface
{
    private const HEADER = 'Sec-GPC';
    private const RAISED = '1';

    /**
     * @param RequestInterface $request
     */
    public function __construct(private readonly RequestInterface $request)
    {
    }

    /**
     * @inheritDoc
     */
    public function isRaised(): bool
    {
        if (!$this->request instanceof HttpRequest) {
            return false;
        }
        $value = $this->request->getHeader(self::HEADER);

        return is_string($value) && trim($value) === self::RAISED;
    }
}
