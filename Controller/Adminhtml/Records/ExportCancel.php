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
use Hryvinskyi\CookieConsent\Model\Admin\Records\RecordExports;
use Hryvinskyi\CookieConsent\Model\Admin\Records\RecordsLinks;
use Hryvinskyi\CookieConsent\Model\Admin\Records\RecordsPermissions;
use Hryvinskyi\CookieConsent\Model\Admin\Records\RecordsRequest;
use Hryvinskyi\CookieConsent\Model\Admin\Records\SignedInAdmin;
use Magento\Backend\App\Action;
use Magento\Backend\App\Action\Context;
use Magento\Framework\App\Action\HttpPostActionInterface;
use Magento\Framework\Controller\Result\Json;

/**
 * Cancels an export of the signed-in admin while it is still being built: `{"export": <id>}` in, `{"export": …}` out
 *
 * Allowed only to an admin who may export records; the form key travels in the query string. The partial file is
 * deleted; an export that is already final is left as it is. Another admin's export, and one that does not exist,
 * answer 400 `{"error": "unknown_export"}`.
 */
class ExportCancel extends Action implements HttpPostActionInterface
{
    public const ADMIN_RESOURCE = RecordsPermissions::EXPORT_RESOURCE;

    /** The route path an address of this endpoint is built from: the route id, never the front name */
    public const ROUTE = RecordsLinks::EXPORT_CANCEL_ROUTE;

    /**
     * @param Context $context
     * @param JsonBodyInterface $jsonBody
     * @param RecordsRequest $requests
     * @param RecordExports $exports
     * @param SignedInAdmin $admin
     * @param JsonAnswerInterface $jsonAnswer
     */
    public function __construct(
        Context $context,
        private readonly JsonBodyInterface $jsonBody,
        private readonly RecordsRequest $requests,
        private readonly RecordExports $exports,
        private readonly SignedInAdmin $admin,
        private readonly JsonAnswerInterface $jsonAnswer
    ) {
        parent::__construct($context);
    }

    /**
     * Cancel the export and answer it as it stands then
     *
     * @return Json
     */
    public function execute(): Json
    {
        return $this->jsonAnswer->answer(
            'cookie_consent.records.export_cancel',
            fn (): array => $this->exports->cancel(
                $this->requests->exportId($this->jsonBody->read($this->getRequest())),
                $this->admin->id()
            )
        );
    }
}
