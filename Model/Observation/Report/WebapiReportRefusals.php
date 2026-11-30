<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Observation\Report;

use Magento\Framework\Webapi\Exception as WebapiException;

/**
 * Refuses a browser's report with the platform's web API error and its HTTP status
 *
 * The web API passes its own error through as it is — its status and message, nothing masked and nothing logged
 * — so a refusal here is an answer to the caller, not a fault of the server. Messages name a field at most, never
 * a value.
 */
class WebapiReportRefusals implements ReportRefusalsInterface
{
    /**
     * @inheritDoc
     */
    public function invalidField(ReportField $field): never
    {
        throw new WebapiException(
            __('The observation field "%1" is not valid.', $field->value),
            0,
            WebapiException::HTTP_BAD_REQUEST
        );
    }

    /**
     * @inheritDoc
     */
    public function throttled(): never
    {
        throw new WebapiException(
            __('Too many observations were sent. Try again later.'),
            0,
            WebapiException::HTTP_TOO_MANY_REQUESTS
        );
    }
}
