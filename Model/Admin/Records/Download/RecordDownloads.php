<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Admin\Records\Download;

use Hryvinskyi\CookieConsent\Api\Data\ExportFileInterface;
use Hryvinskyi\DocumentExport\Api\Download\ContentAttachmentFactoryInterface;
use Hryvinskyi\DocumentExport\Api\Download\FileAttachmentFactoryInterface;
use Magento\Framework\App\ResponseInterface;
use Magento\Framework\Controller\Result\Raw;
use Magento\Framework\Controller\ResultFactory;

/**
 * The answers of the Records page's two downloads: a record as a PDF, an export as its CSV file, and the refusal of
 * either when there is nothing to send
 *
 * Both files hold personal data, so each is sent as a private download that no browser or proxy may keep and that
 * is never sniffed as another type: the PDF, made in memory, as bytes, and the export's file streamed from where it
 * lies. A refusal is a plain 404 that no browser or proxy may keep either, saying in the admin's language that there
 * is nothing to download, without saying whether the record or export ever existed or whose it is.
 */
class RecordDownloads
{
    private const NOT_FOUND = 404;
    private const NO_STORE = 'no-store, no-cache, must-revalidate, max-age=0';
    private const PDF_TYPE = 'application/pdf';
    private const PDF_NAME_PREFIX = 'consent-record-';
    private const PDF_NAME_SUFFIX = '.pdf';
    private const CSV_TYPE = 'text/csv; charset=UTF-8';

    /**
     * @param ResultFactory $results
     * @param ContentAttachmentFactoryInterface $contents
     * @param FileAttachmentFactoryInterface $attachments
     */
    public function __construct(
        private readonly ResultFactory $results,
        private readonly ContentAttachmentFactoryInterface $contents,
        private readonly FileAttachmentFactoryInterface $attachments
    ) {
    }

    /**
     * A record's PDF as a download named after its consent id
     *
     * @param string $consentId a lower-case UUID v4
     * @param string $bytes the PDF
     * @return ResponseInterface
     */
    public function pdf(string $consentId, string $bytes): ResponseInterface
    {
        return $this->contents->create(
            $bytes,
            self::PDF_NAME_PREFIX . $consentId . self::PDF_NAME_SUFFIX,
            self::PDF_TYPE
        );
    }

    /**
     * An export's file as a download under its own name, streamed from where it lies
     *
     * @param ExportFileInterface $file
     * @return ResponseInterface
     * @throws \Magento\Framework\Exception\FileSystemException when the file's size cannot be read
     */
    public function export(ExportFileInterface $file): ResponseInterface
    {
        return $this->attachments->create($file->getPath(), $file->getFileName(), self::CSV_TYPE);
    }

    /**
     * The refusal of a download there is nothing for
     *
     * @return Raw
     */
    public function notFound(): Raw
    {
        $raw = $this->raw();
        $raw->setHttpResponseCode(self::NOT_FOUND);
        $raw->setHeader('Content-Type', 'text/plain; charset=UTF-8', true);
        $raw->setHeader('Cache-Control', self::NO_STORE, true);

        return $raw->setContents(
            (string) __('There is nothing to download here: it does not exist, or it is no longer offered.')
        );
    }

    /**
     * A new raw result
     *
     * @return Raw
     */
    private function raw(): Raw
    {
        $raw = $this->results->create(ResultFactory::TYPE_RAW);
        if (!$raw instanceof Raw) {
            throw new \LogicException('The result factory makes raw results of its raw type.');
        }

        return $raw;
    }
}
