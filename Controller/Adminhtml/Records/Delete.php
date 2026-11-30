<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Controller\Adminhtml\Records;

use Hryvinskyi\AdminSetupWizard\Api\Http\JsonAnswerInterface;
use Hryvinskyi\AdminSetupWizard\Api\Http\JsonBodyInterface;
use Hryvinskyi\CookieConsent\Model\Admin\Records\HistoryDeletion;
use Hryvinskyi\CookieConsent\Model\Admin\Records\RecordsLinks;
use Hryvinskyi\CookieConsent\Model\Admin\Records\RecordsPermissions;
use Hryvinskyi\CookieConsent\Model\Admin\Records\RecordsRequest;
use Magento\Backend\App\Action;
use Magento\Backend\App\Action\Context;
use Magento\Framework\App\Action\HttpPostActionInterface;
use Magento\Framework\Controller\Result\Json;

/**
 * Deletes the whole history of a consent id — every earlier and later record of it, never one alone:
 * `{"id": "<consent id>"}` in, `{"deleted": n}` out
 *
 * Allowed only to an admin who may delete histories, a permission of its own under the records page's. The admin's
 * form key travels in the query string; the platform refuses a request without it before this action runs. The id is
 * checked as on the find endpoint (400 `{"error": "invalid_id"}`); a history longer than one deletion may take answers
 * 400 `{"error": "history_too_long"}` and nothing is deleted. The id is never logged.
 */
class Delete extends Action implements HttpPostActionInterface
{
    public const ADMIN_RESOURCE = RecordsPermissions::DELETE_RESOURCE;

    /** The route path an address of this endpoint is built from: the route id, never the front name */
    public const ROUTE = RecordsLinks::DELETE_ROUTE;

    /**
     * @param Context $context
     * @param JsonBodyInterface $jsonBody
     * @param RecordsRequest $requests
     * @param HistoryDeletion $deletion
     * @param JsonAnswerInterface $jsonAnswer
     */
    public function __construct(
        Context $context,
        private readonly JsonBodyInterface $jsonBody,
        private readonly RecordsRequest $requests,
        private readonly HistoryDeletion $deletion,
        private readonly JsonAnswerInterface $jsonAnswer
    ) {
        parent::__construct($context);
    }

    /**
     * Delete the history and answer how many records went
     *
     * @return Json
     */
    public function execute(): Json
    {
        return $this->jsonAnswer->answer(
            'cookie_consent.records.delete',
            fn (): array => $this->deletion->delete(
                $this->requests->consentId($this->jsonBody->read($this->getRequest()))
            )
        );
    }
}
