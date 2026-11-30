<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Export;

use Hryvinskyi\CookieConsent\Api\Data\ConsentRecordInterface;
use Hryvinskyi\DocumentExport\Api\Csv\CsvLineInterface;

/**
 * The content of a consent record export: a UTF-8 byte-order mark and the header, then one row per record
 *
 * Times are written in UTC, ISO 8601. The test column is there only when the export takes test-mode records; it says
 * `yes` for one. The address is written as the record holds it: anonymised, or empty when the store keeps none.
 * Every line goes through the CSV line, so a client's text never reaches a spreadsheet as a formula.
 */
class RecordCsv
{
    /** The UTF-8 byte-order mark, so a spreadsheet reads the file as UTF-8 */
    public const BOM = "\xEF\xBB\xBF";

    private const TIME_FORMAT = 'Y-m-d\TH:i:s\Z';
    private const CODE_SEPARATOR = ' ';
    private const TEST_YES = 'yes';

    /**
     * @param CsvLineInterface $line
     * @param StoreCodesInterface $stores
     */
    public function __construct(
        private readonly CsvLineInterface $line,
        private readonly StoreCodesInterface $stores
    ) {
    }

    /**
     * The start of the file: the byte-order mark and the header row
     *
     * @param bool $includeTest whether the file has the test column
     * @return string
     */
    public function opening(bool $includeTest): string
    {
        $header = [
            (string) __('Recorded at (UTC)'),
            (string) __('Consent ID'),
            (string) __('Replaces ID'),
            (string) __('Store view'),
            (string) __('Revision'),
            (string) __('Policy hash'),
            (string) __('Choice'),
            (string) __('Allowed categories'),
            (string) __('Decided at (UTC)'),
            (string) __('Made in'),
            (string) __('Page'),
        ];
        if ($includeTest) {
            $header[] = (string) __('Test');
        }
        $header[] = (string) __('IP address');
        $header[] = (string) __('User agent');

        return self::BOM . $this->line->line($header);
    }

    /**
     * The rows of the records, in the order given
     *
     * @param iterable<ConsentRecordInterface> $records
     * @param bool $includeTest whether the file has the test column
     * @return string
     */
    public function rows(iterable $records, bool $includeTest): string
    {
        $lines = '';
        foreach ($records as $record) {
            $lines .= $this->line->line($this->values($record, $includeTest));
        }

        return $lines;
    }

    /**
     * The values of one record, in the header's order
     *
     * @param ConsentRecordInterface $record
     * @param bool $includeTest
     * @return list<string>
     */
    private function values(ConsentRecordInterface $record, bool $includeTest): array
    {
        $values = [
            gmdate(self::TIME_FORMAT, $record->getRecordedAt()),
            $record->getConsentId(),
            $record->getReplacesId() ?? '',
            $this->stores->code($record->getStoreId()),
            (string) $record->getRevision(),
            $record->getPolicyHash(),
            $record->getMethod()->value,
            implode(self::CODE_SEPARATOR, $record->getGrantedCodes()),
            gmdate(self::TIME_FORMAT, $record->getDecidedAt()),
            $record->getSource()->value,
            $record->getPage(),
        ];
        if ($includeTest) {
            $values[] = $record->isTest() ? self::TEST_YES : '';
        }
        $values[] = $record->getIp() ?? '';
        $values[] = $record->getUserAgent();

        return $values;
    }
}
