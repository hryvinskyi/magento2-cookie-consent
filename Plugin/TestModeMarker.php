<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Plugin;

use Hryvinskyi\CookieConsent\Model\TestMode\TestMarkerInterface;
use Magento\Framework\App\Response\Http as HttpResponse;

/**
 * Writes or removes the test marker cookie as a storefront response is sent
 *
 * Sending is the one moment every storefront answer passes through, the ones the built-in page cache answers
 * included, and it comes after the page cache has stored a page and dropped the cookies set while building it:
 * the platform sets its own vary cookie here for the same reason. A response whose headers have left already is
 * left alone.
 */
class TestModeMarker
{
    /**
     * @param TestMarkerInterface $marker
     */
    public function __construct(private readonly TestMarkerInterface $marker)
    {
    }

    /**
     * Keep the marker in step with the request before the response's headers leave
     *
     * @param HttpResponse $subject
     * @return void
     */
    public function beforeSendResponse(HttpResponse $subject): void
    {
        if ($subject->headersSent()) {
            return;
        }
        $this->marker->apply();
    }
}
