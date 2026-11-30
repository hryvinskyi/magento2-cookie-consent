<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Record\Recorder;

use Magento\Framework\Webapi\Exception as WebapiException;
use Magento\Framework\Webapi\Rest\Response as RestResponse;

/**
 * Refuses a decision with the platform's web API error and the HTTP status the browser acts on
 *
 * The web API passes its own error through as it is — its status and message, nothing masked and nothing logged
 * — so a refusal here is an answer to the caller, not a fault of the server. Messages name a field at most, never
 * a value. The `Retry-After` header goes on the REST response the platform sends; an error answer keeps the
 * headers set on it before the error. The response is the REST area's shared one, reached through its proxy so
 * that nothing is built outside that area.
 */
class WebapiRefusals implements RefusalsInterface
{
    /** The platform's web API error names no constant for these two statuses */
    private const CONFLICT = 409;
    private const SERVICE_UNAVAILABLE = 503;

    private const RETRY_AFTER = 'Retry-After';

    /**
     * @param RestResponse $response
     */
    public function __construct(private readonly RestResponse $response)
    {
    }

    /**
     * @inheritDoc
     */
    public function notManaged(): never
    {
        throw new WebapiException(
            __('Consent is not managed on this store.'),
            0,
            WebapiException::HTTP_NOT_FOUND
        );
    }

    /**
     * @inheritDoc
     */
    public function invalidField(DecisionField $field): never
    {
        throw new WebapiException(
            __('The decision field "%1" is not valid.', $field->value),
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
            __('Too many decisions were sent. Try again later.'),
            0,
            WebapiException::HTTP_TOO_MANY_REQUESTS
        );
    }

    /**
     * @inheritDoc
     */
    public function retryLater(int $seconds): never
    {
        $this->response->setHeader(self::RETRY_AFTER, (string) $seconds, true);

        throw new WebapiException(
            __('The decision cannot be recorded yet. Try again later.'),
            0,
            self::SERVICE_UNAVAILABLE
        );
    }

    /**
     * @inheritDoc
     */
    public function conflict(): never
    {
        throw new WebapiException(
            __('Another decision is already recorded under this consent id.'),
            0,
            self::CONFLICT
        );
    }
}
