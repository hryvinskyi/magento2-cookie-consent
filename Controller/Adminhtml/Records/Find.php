<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Controller\Adminhtml\Records;

use Hryvinskyi\AdminSetupWizard\Api\Http\JsonAnswerInterface;
use Hryvinskyi\CookieConsent\Model\Admin\Records\RecordLookup;
use Hryvinskyi\CookieConsent\Model\Admin\Records\RecordsLinks;
use Hryvinskyi\CookieConsent\Model\Admin\Records\RecordsPermissions;
use Hryvinskyi\CookieConsent\Model\Admin\Records\RecordsRequest;
use Magento\Backend\App\Action;
use Magento\Backend\App\Action\Context;
use Magento\Framework\App\Action\HttpGetActionInterface;
use Magento\Framework\Controller\Result\Json;

/**
 * Finds a record by the consent id a visitor or an authority quotes: `?id=<consent id>` in, the record as the drawer
 * opens it out (`{"detail": …}`, with `"erase"` for an admin who may delete histories)
 *
 * The id is lower-cased and checked as a UUID v4 before any lookup: anything else answers 400
 * `{"error": "invalid_id"}`. An id no record has answers 400 `{"error": "not_found"}`, which the page words with the
 * two usual reasons. The id is never logged.
 */
class Find extends Action implements HttpGetActionInterface
{
    public const ADMIN_RESOURCE = RecordsPermissions::READ_RESOURCE;

    /** The route path an address of this endpoint is built from: the route id, never the front name */
    public const ROUTE = RecordsLinks::FIND_ROUTE;

    /**
     * @param Context $context
     * @param RecordsRequest $requests
     * @param RecordLookup $lookup
     * @param JsonAnswerInterface $jsonAnswer
     */
    public function __construct(
        Context $context,
        private readonly RecordsRequest $requests,
        private readonly RecordLookup $lookup,
        private readonly JsonAnswerInterface $jsonAnswer
    ) {
        parent::__construct($context);
    }

    /**
     * Answer the record found
     *
     * @return Json
     */
    public function execute(): Json
    {
        return $this->jsonAnswer->answer(
            'cookie_consent.records.find',
            fn (): array => $this->lookup->open($this->requests->consentId($this->getRequest()->getParams()))
        );
    }
}
