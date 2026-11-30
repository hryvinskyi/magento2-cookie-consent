<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Controller\Adminhtml\Records;

use Hryvinskyi\AdminSetupWizard\Api\Exception\InvalidWizardRequestException;
use Hryvinskyi\CookieConsent\Api\RecordExportInterface;
use Hryvinskyi\CookieConsent\Model\Admin\Records\Download\RecordDownloads;
use Hryvinskyi\CookieConsent\Model\Admin\Records\RecordsLinks;
use Hryvinskyi\CookieConsent\Model\Admin\Records\RecordsPermissions;
use Hryvinskyi\CookieConsent\Model\Admin\Records\RecordsRequest;
use Hryvinskyi\CookieConsent\Model\Admin\Records\SignedInAdmin;
use Magento\Backend\App\Action;
use Magento\Backend\App\Action\Context;
use Magento\Framework\App\Action\HttpGetActionInterface;
use Magento\Framework\App\ResponseInterface;
use Magento\Framework\Controller\Result\Raw;
use Magento\Framework\Exception\NoSuchEntityException;

/**
 * Downloads the complete file of an export of the signed-in admin: `?export=<id>` in, the CSV as an attachment out,
 * streamed from where it lies under the platform's `var` directory and never kept by the browser
 *
 * Allowed only to an admin who may export records. An export that is not complete, has expired or was cancelled,
 * another admin's, and one that does not exist all answer 404 with a plain line.
 */
class ExportDownload extends Action implements HttpGetActionInterface
{
    public const ADMIN_RESOURCE = RecordsPermissions::EXPORT_RESOURCE;

    /** The route path an address of this endpoint is built from: the route id, never the front name */
    public const ROUTE = RecordsLinks::EXPORT_DOWNLOAD_ROUTE;

    /**
     * @param Context $context
     * @param RecordsRequest $requests
     * @param RecordExportInterface $exports
     * @param RecordDownloads $downloads
     * @param SignedInAdmin $admin
     */
    public function __construct(
        Context $context,
        private readonly RecordsRequest $requests,
        private readonly RecordExportInterface $exports,
        private readonly RecordDownloads $downloads,
        private readonly SignedInAdmin $admin
    ) {
        parent::__construct($context);
    }

    /**
     * Answer the export's file, or that there is none
     *
     * @return ResponseInterface|Raw
     * @throws \Magento\Framework\Exception\FileSystemException when the file's size cannot be read
     */
    public function execute(): ResponseInterface|Raw
    {
        try {
            return $this->downloads->export($this->exports->open(
                $this->requests->exportId($this->getRequest()->getParams()),
                $this->admin->id()
            ));
        } catch (InvalidWizardRequestException | NoSuchEntityException) {
            return $this->downloads->notFound();
        }
    }
}
