<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Unit\Model\Admin\Records;

use Hryvinskyi\CookieConsent\Api\Data\AskAgain;
use Hryvinskyi\CookieConsent\Api\Data\ConsentRecordInterface;
use Hryvinskyi\CookieConsent\Api\Data\DecisionMethod;
use Hryvinskyi\CookieConsent\Api\Data\DecisionSource;
use Hryvinskyi\CookieConsent\Api\Data\RecordDetailInterface;
use Hryvinskyi\CookieConsent\Api\Data\RecordExportInterface;
use Hryvinskyi\CookieConsent\Api\Data\RecordExportStatus;
use Hryvinskyi\CookieConsent\Model\Admin\Records\CategoryNames;
use Hryvinskyi\CookieConsent\Model\Admin\Records\RecordDetailPresenter;
use Hryvinskyi\CookieConsent\Model\Admin\Records\RecordRowPresenter;
use Hryvinskyi\CookieConsent\Model\Export\ExportJob;
use Hryvinskyi\CookieConsent\Model\Record\Detail\DescribedRecord;
use Hryvinskyi\CookieConsent\Model\Record\Detail\RecordCategoryState;
use Hryvinskyi\CookieConsent\Model\Record\Detail\ShownBanner;
use Hryvinskyi\CookieConsent\Test\Unit\Fake\CategoryFake;
use Hryvinskyi\CookieConsent\Test\Unit\Fake\CategoryRepositoryFake;
use Hryvinskyi\CookieConsent\Test\Unit\Model\Overview\Fake\CategoryOptionsFake;
use Hryvinskyi\CookieConsent\Test\Unit\Model\Record\Fake\ConsentRecordFactoryFake;

/**
 * The Records page's data contract (`Test/_contract/admin-pages/records-data.json`), which the island's tests read
 * as the server's answers, and the record, detail and export it is presented from. The shop has the four shipped
 * categories, the necessary one essential, each named as the code with a capital.
 */
class RecordsFixture
{
    private const CONTRACT = __DIR__ . '/../../../../_contract/admin-pages/records-data.json';

    public const HASH = 'aaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaa';

    /**
     * A part of the contract: `row`, `opened`, `export` or `notice`
     *
     * @param string ...$path
     * @return array<mixed>
     */
    public static function at(string ...$path): array
    {
        $value = json_decode((string) file_get_contents(self::CONTRACT), true, 512, JSON_THROW_ON_ERROR);
        foreach ($path as $key) {
            $value = is_array($value) ? ($value[$key] ?? null) : null;
        }
        if (!is_array($value)) {
            throw new \LogicException('records-data.json holds no object at ' . implode('.', $path));
        }

        return $value;
    }

    /**
     * The names of the shop's categories, as the page shows them
     */
    public static function categoryNames(): CategoryNames
    {
        return new CategoryNames(
            new CategoryRepositoryFake([
                CategoryFake::shipped('necessary', true),
                CategoryFake::shipped('preferences'),
                CategoryFake::shipped('statistics'),
                CategoryFake::shipped('marketing'),
            ]),
            new CategoryOptionsFake([
                'necessary' => 'Necessary',
                'preferences' => 'Preferences',
                'statistics' => 'Statistics',
                'marketing' => 'Marketing',
            ])
        );
    }

    public static function rows(): RecordRowPresenter
    {
        return new RecordRowPresenter(self::categoryNames());
    }

    public static function details(): RecordDetailPresenter
    {
        return new RecordDetailPresenter(self::rows());
    }

    /**
     * The record a row of the contract was presented from: the necessary category and every one the row names
     *
     * @param array<mixed> $row
     */
    public static function record(array $row): ConsentRecordInterface
    {
        $codes = ['necessary'];
        foreach (self::list($row['allowed'] ?? null) as $name) {
            $codes[] = strtolower(self::string($name));
        }

        return (new ConsentRecordFactoryFake())->create(
            self::string($row['consentId'] ?? null),
            self::int($row['storeId'] ?? null),
            self::HASH,
            self::int($row['revision'] ?? null),
            DecisionMethod::from(self::string($row['method'] ?? null)),
            $codes,
            self::int($row['decidedAt'] ?? null),
            self::int($row['recordedAt'] ?? null),
            '',
            null,
            null,
            ($row['test'] ?? null) === true,
            self::string($row['page'] ?? null),
            DecisionSource::from(self::string($row['source'] ?? null))
        );
    }

    /**
     * The detail the contract's opened record was presented from
     */
    public static function detail(): RecordDetailInterface
    {
        $detail = self::at('opened', 'detail');
        $shown = is_array($detail['shown'] ?? null) ? $detail['shown'] : [];
        $categories = [];
        foreach (self::list($detail['categories'] ?? null) as $category) {
            $category = is_array($category) ? $category : [];
            $categories[] = new RecordCategoryState(
                self::string($category['code'] ?? null),
                self::string($category['name'] ?? null),
                '',
                ($category['essential'] ?? null) === true,
                ($category['allowed'] ?? null) === true
            );
        }
        $history = [];
        foreach (self::list($detail['history'] ?? null) as $row) {
            $history[] = self::record(is_array($row) ? $row : []);
        }
        $buttons = array_map(self::string(...), self::list($shown['buttons'] ?? null));

        return new DescribedRecord(
            self::record(self::at('opened', 'detail', 'record')),
            ($detail['hasSnapshot'] ?? null) === true,
            $categories,
            AskAgain::from(self::string($detail['askAgain'] ?? null)),
            self::int($detail['deletedAt'] ?? null),
            new ShownBanner(
                ($shown['hasWording'] ?? null) === true,
                ($shown['signalNotice'] ?? null) === true,
                self::string($shown['title'] ?? null),
                self::string($shown['message'] ?? null),
                $buttons,
                ($shown['hasDeclaration'] ?? null) === true,
                self::int($shown['trackers'] ?? null),
                self::int($shown['categories'] ?? null)
            ),
            $history,
            self::int($detail['revisionRaisedAt'] ?? null),
            null
        );
    }

    /**
     * The export the contract's export was presented from
     */
    public static function export(): RecordExportInterface
    {
        $export = self::at('export');

        return new ExportJob(
            self::int($export['id'] ?? null),
            RecordExportStatus::from(self::string($export['status'] ?? null)),
            self::int($export['total'] ?? null),
            ($export['capped'] ?? null) === true,
            self::int($export['done'] ?? null),
            ($export['test'] ?? null) === true,
            self::string($export['fileName'] ?? null),
            self::int($export['createdAt'] ?? null),
            self::int($export['readyAt'] ?? null),
            self::int($export['expiresAt'] ?? null)
        );
    }

    /**
     * @return list<mixed>
     */
    private static function list(mixed $value): array
    {
        return is_array($value) ? array_values($value) : [];
    }

    private static function int(mixed $value): int
    {
        return is_int($value) ? $value : throw new \LogicException('records-data.json: expected a number');
    }

    private static function string(mixed $value): string
    {
        return is_string($value) ? $value : throw new \LogicException('records-data.json: expected a text');
    }
}
