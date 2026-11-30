<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Controller\Adminhtml\Records;

use Hryvinskyi\AdminSetupWizard\Api\Http\JsonAnswerInterface;
use Hryvinskyi\CookieConsent\Model\Admin\Records\RecordExports;
use Hryvinskyi\CookieConsent\Model\Admin\Records\RecordsLinks;
use Hryvinskyi\CookieConsent\Model\Admin\Records\RecordsPermissions;
use Hryvinskyi\CookieConsent\Model\Admin\Records\RecordsRequest;
use Hryvinskyi\CookieConsent\Model\Admin\Records\SignedInAdmin;
use Magento\Backend\App\Action;
use Magento\Backend\App\Action\Context;
use Magento\Framework\App\Action\HttpGetActionInterface;
use Magento\Framework\Controller\Result\Json;

/**
 * Answers how far an export of the signed-in admin has got: `?export=<id>` in, `{"export": …}` out
 *
 * Allowed only to an admin who may export records. Another admin's export, and one that does not exist, answer 400
 * `{"error": "unknown_export"}`.
 */
class ExportStatus extends Action implements HttpGetActionInterface
{
    public const ADMIN_RESOURCE = RecordsPermissions::EXPORT_RESOURCE;

    /** The route path an address of this endpoint is built from: the route id, never the front name */
    public const ROUTE = RecordsLinks::EXPORT_STATUS_ROUTE;

    /**
     * @param Context $context
     * @param RecordsRequest $requests
     * @param RecordExports $exports
     * @param SignedInAdmin $admin
     * @param JsonAnswerInterface $jsonAnswer
     */
    public function __construct(
        Context $context,
        private readonly RecordsRequest $requests,
        private readonly RecordExports $exports,
        private readonly SignedInAdmin $admin,
        private readonly JsonAnswerInterface $jsonAnswer
    ) {
        parent::__construct($context);
    }

    /**
     * Answer the export as it stands
     *
     * @return Json
     */
    public function execute(): Json
    {
        return $this->jsonAnswer->answer(
            'cookie_consent.records.export_status',
            fn (): array => $this->exports->status(
                $this->requests->exportId($this->getRequest()->getParams()),
                $this->admin->id()
            )
        );
    }
}
