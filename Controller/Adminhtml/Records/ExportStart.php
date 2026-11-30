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
 * Starts exporting the records the filters match to a CSV file built in the background:
 * `{"period": …, "store": …, "method": …, "test": 0|1}` in (the list's filters as they stand), `{"export": …}` out
 *
 * Allowed only to an admin who may export records. The export is the signed-in admin's, read from the backend
 * session; an admin with an export still active gets that one back. A filter the page does not offer answers 400.
 */
class ExportStart extends Action implements HttpPostActionInterface
{
    public const ADMIN_RESOURCE = RecordsPermissions::EXPORT_RESOURCE;

    /** The route path an address of this endpoint is built from: the route id, never the front name */
    public const ROUTE = RecordsLinks::EXPORT_START_ROUTE;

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
     * Start the export and answer it as it stands
     *
     * @return Json
     */
    public function execute(): Json
    {
        return $this->jsonAnswer->answer(
            'cookie_consent.records.export_start',
            fn (): array => $this->exports->start(
                $this->requests->filters($this->jsonBody->read($this->getRequest())),
                $this->admin->id()
            )
        );
    }
}
