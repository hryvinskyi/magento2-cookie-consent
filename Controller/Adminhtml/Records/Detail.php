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
 * Opens a record of the list in the drawer: `?id=<consent id>` in, `{"detail": …}` out — the record, the categories
 * of its snapshot, what the visitor was shown and the history of its id
 *
 * For an admin who may delete histories the answer also carries `"erase": {"count": n, "tooLong": bool}`, the number
 * of records deleting the id's history would delete now, which the drawer's confirmation states; without that
 * permission there is no `erase` member. A malformed id answers 400 `{"error": "invalid_id"}`, one no record has 400
 * `{"error": "not_found"}`. The id is never logged.
 */
class Detail extends Action implements HttpGetActionInterface
{
    public const ADMIN_RESOURCE = RecordsPermissions::READ_RESOURCE;

    /** The route path an address of this endpoint is built from: the route id, never the front name */
    public const ROUTE = RecordsLinks::DETAIL_ROUTE;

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
     * Answer the record opened
     *
     * @return Json
     */
    public function execute(): Json
    {
        return $this->jsonAnswer->answer(
            'cookie_consent.records.detail',
            fn (): array => $this->lookup->open($this->requests->consentId($this->getRequest()->getParams()))
        );
    }
}
