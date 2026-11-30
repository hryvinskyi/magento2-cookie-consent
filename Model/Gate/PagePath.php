<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Gate;

use Magento\Framework\App\Request\Http as HttpRequest;
use Magento\Framework\App\RequestInterface;

/**
 * Reads the path of the request's address from the request line, before the platform takes anything off it
 *
 * The path the platform routes by has the installation's sub-directory and the store code taken off; the browser's
 * path of the same page keeps both, so the request line is read instead, up to its query. A request that is not an
 * HTTP request (the command line) has no address.
 */
class PagePath implements PagePathInterface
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
        $address = (string) $this->request->getRequestUri();

        return substr($address, 0, strcspn($address, '?#'));
    }
}
