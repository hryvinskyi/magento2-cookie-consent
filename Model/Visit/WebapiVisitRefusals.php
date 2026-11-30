<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Visit;

use Magento\Framework\Webapi\Exception as WebapiException;

/**
 * Refuses a visit report with the platform's web API error and its HTTP status
 *
 * The web API passes its own error through as it is — its status and message, nothing masked and nothing logged —
 * so a refusal here is an answer to the caller, not a fault of the server.
 */
class WebapiVisitRefusals implements VisitRefusalsInterface
{
    /**
     * @inheritDoc
     */
    public function invalidKind(): never
    {
        throw new WebapiException(__('The visit kind is not valid.'), 0, WebapiException::HTTP_BAD_REQUEST);
    }

    /**
     * @inheritDoc
     */
    public function throttled(): never
    {
        throw new WebapiException(
            __('Too many visits were reported. Try again later.'),
            0,
            WebapiException::HTTP_TOO_MANY_REQUESTS
        );
    }
}
