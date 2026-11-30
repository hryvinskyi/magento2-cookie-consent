<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Request;

use Hryvinskyi\CookieConsent\Model\Cookie\ConsentCookieNamesInterface;
use Magento\Framework\App\RequestInterface;
use Magento\Framework\Stdlib\Cookie\CookieReaderInterface;

/**
 * Reads the test mode parameter and the test marker cookie from the platform's request and cookie reader
 *
 * The parameter is read wherever the request holds parameters — the query, or a path segment of a storefront
 * address — so an address the module builds for a test request can carry it too. The marker counts only with the
 * value the module writes.
 */
class TestModeRequest implements TestModeRequestInterface
{
    /**
     * @param RequestInterface $request
     * @param CookieReaderInterface $cookies
     * @param ConsentCookieNamesInterface $names
     */
    public function __construct(
        private readonly RequestInterface $request,
        private readonly CookieReaderInterface $cookies,
        private readonly ConsentCookieNamesInterface $names
    ) {
    }

    /**
     * @inheritDoc
     */
    public function asksToEnter(): bool
    {
        return $this->parameter() === self::ENTER;
    }

    /**
     * @inheritDoc
     */
    public function asksToLeave(): bool
    {
        return $this->parameter() === self::LEAVE;
    }

    /**
     * @inheritDoc
     */
    public function carriesMarker(): bool
    {
        return $this->cookies->getCookie($this->names->marker()) === self::MARKER_VALUE;
    }

    /**
     * The parameter as text; null when the request carries none, or carries it as a list
     *
     * @return string|null
     */
    private function parameter(): ?string
    {
        $value = $this->request->getParam(self::PARAM);

        return is_string($value) ? trim($value) : null;
    }
}
