<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Guard;

use Magento\Framework\App\Request\Http as HttpRequest;
use Magento\Framework\App\RequestInterface;

/**
 * The path the visitor asked for, before the platform rewrote it to a route: the page they were on
 *
 * A request that is not an HTTP request (the command line) has no path. The inbox keeps a path only when it is a
 * pathname, so whatever this answers is judged again there.
 */
class RequestPath implements RequestPathInterface
{
    /**
     * @param RequestInterface $request
     */
    public function __construct(private readonly RequestInterface $request)
    {
    }

    /**
     * @inheritDoc
     */
    public function current(): string
    {
        if (!$this->request instanceof HttpRequest) {
            return '';
        }
        return $this->request->getOriginalPathInfo();
    }
}
