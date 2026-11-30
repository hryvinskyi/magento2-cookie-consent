<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Controller\Adminhtml\Records;

use Hryvinskyi\AdminSetupWizard\Api\Exception\InvalidWizardRequestException;
use Hryvinskyi\CookieConsent\Api\RecordDocumentInterface;
use Hryvinskyi\CookieConsent\Model\Admin\Records\Download\RecordDownloads;
use Hryvinskyi\CookieConsent\Model\Admin\Records\RecordsLinks;
use Hryvinskyi\CookieConsent\Model\Admin\Records\RecordsPermissions;
use Hryvinskyi\CookieConsent\Model\Admin\Records\RecordsRequest;
use Magento\Backend\App\Action;
use Magento\Backend\App\Action\Context;
use Magento\Framework\App\Action\HttpGetActionInterface;
use Magento\Framework\App\ResponseInterface;
use Magento\Framework\Controller\Result\Raw;
use Magento\Framework\Exception\NoSuchEntityException;
use Magento\Framework\Locale\ResolverInterface;
use Magento\Framework\Stdlib\DateTime\TimezoneInterface;

/**
 * Downloads one record as a PDF to hand to the visitor it is about, or to an authority: `?id=<consent id>` in,
 * `consent-record-<id>.pdf` out, labelled in the admin's language and timed in the configured time zone
 *
 * A malformed id, and one no record has, answer 404 with a plain line; the document is never kept by the browser.
 */
class Pdf extends Action implements HttpGetActionInterface
{
    public const ADMIN_RESOURCE = RecordsPermissions::READ_RESOURCE;

    /** The route path an address of this endpoint is built from: the route id, never the front name */
    public const ROUTE = RecordsLinks::PDF_ROUTE;

    /**
     * @param Context $context
     * @param RecordsRequest $requests
     * @param RecordDocumentInterface $documents
     * @param RecordDownloads $downloads
     * @param ResolverInterface $locale the admin user's interface locale
     * @param TimezoneInterface $timezone
     */
    public function __construct(
        Context $context,
        private readonly RecordsRequest $requests,
        private readonly RecordDocumentInterface $documents,
        private readonly RecordDownloads $downloads,
        private readonly ResolverInterface $locale,
        private readonly TimezoneInterface $timezone
    ) {
        parent::__construct($context);
    }

    /**
     * Answer the record's PDF, or that there is none
     *
     * @return ResponseInterface|Raw
     */
    public function execute(): ResponseInterface|Raw
    {
        try {
            $consentId = $this->requests->consentId($this->getRequest()->getParams());

            return $this->downloads->pdf(
                $consentId,
                $this->documents->pdf($consentId, $this->locale->getLocale(), $this->timezone->getConfigTimezone())
            );
        } catch (InvalidWizardRequestException | NoSuchEntityException) {
            return $this->downloads->notFound();
        }
    }
}
