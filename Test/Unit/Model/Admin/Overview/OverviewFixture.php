<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Unit\Model\Admin\Overview;

use Hryvinskyi\CookieConsent\Api\Data\ChoiceBasis;
use Hryvinskyi\CookieConsent\Api\Data\ChoiceOverviewInterface;
use Hryvinskyi\CookieConsent\Api\Data\ChoiceSplitInterface;
use Hryvinskyi\CookieConsent\Api\Data\ConsentStatusInterface;
use Hryvinskyi\CookieConsent\Model\Overview\CategoryShare;
use Hryvinskyi\CookieConsent\Model\Overview\ChoiceBucket;
use Hryvinskyi\CookieConsent\Model\Overview\ChoiceOverview;
use Hryvinskyi\CookieConsent\Model\Overview\ChoiceSplit;
use Hryvinskyi\CookieConsent\Model\Overview\StoreChoiceRow;
use Hryvinskyi\CookieConsent\Model\Status\ConsentStatus;
use Hryvinskyi\CookieConsent\Model\Status\StatusFact;

/**
 * The Overview's shared contract fixture (`Test/_contract/admin-pages/overview-data.json`), which the page's browser
 * tests read too, and the read models' own objects built from it
 */
class OverviewFixture
{
    private const FILE = __DIR__ . '/../../../../_contract/admin-pages/overview-data.json';

    /**
     * The fixture's data part
     *
     * @return array<string, mixed>
     */
    public static function data(): array
    {
        $decoded = json_decode((string) file_get_contents(self::FILE), true, 512, JSON_THROW_ON_ERROR);
        if (!is_array($decoded) || !is_array($decoded['data'] ?? null)) {
            throw new \LogicException('overview-data.json holds {"data": {…}}');
        }

        /** @var array<string, mixed> $data */
        $data = $decoded['data'];

        return $data;
    }

    /**
     * A part of the data, as an array
     *
     * @param string ...$path
     * @return array<array-key, mixed>
     */
    public static function at(string ...$path): array
    {
        $value = self::data();
        foreach ($path as $key) {
            $value = is_array($value) ? ($value[$key] ?? null) : null;
        }
        if (!is_array($value)) {
            throw new \LogicException('overview-data.json holds no array at ' . implode('.', $path));
        }

        return $value;
    }

    /**
     * The fixture's choices as the read model's overview
     *
     * @param ChoiceBasis|null $basis Another basis: every split's "No choice" becomes 0
     * @return ChoiceOverviewInterface
     */
    public static function choices(?ChoiceBasis $basis = null): ChoiceOverviewInterface
    {
        $choices = self::at('choices');
        $basis ??= ChoiceBasis::from(self::string($choices['basis']));

        return new ChoiceOverview(
            self::int($choices['days']),
            self::string($choices['from']),
            self::string($choices['to']),
            $choices['storeId'] === null ? null : self::int($choices['storeId']),
            $choices['countingSince'] === null ? null : self::int($choices['countingSince']),
            self::split($choices['split'], $basis),
            self::int($choices['categoryBase']),
            array_map(
                static fn (mixed $share): CategoryShare => new CategoryShare(
                    self::string(self::row($share)['code']),
                    self::string(self::row($share)['name']),
                    self::int(self::row($share)['granted']),
                    self::int(self::row($share)['share'])
                ),
                array_values(self::row($choices['categories']))
            ),
            array_map(
                static fn (mixed $bucket): ChoiceBucket => new ChoiceBucket(
                    self::string(self::row($bucket)['day']),
                    self::string(self::row($bucket)['lastDay']),
                    self::split(self::row($bucket)['split'], $basis)
                ),
                array_values(self::row($choices['buckets']))
            ),
            array_map(
                static fn (mixed $row): StoreChoiceRow => new StoreChoiceRow(
                    self::int(self::row($row)['storeId']),
                    self::split(self::row($row)['split'], $basis)
                ),
                array_values(self::row($choices['stores']))
            )
        );
    }

    /**
     * The fixture's status as the read model's
     *
     * @return ConsentStatusInterface
     */
    public static function status(): ConsentStatusInterface
    {
        $status = self::at('status');

        return new ConsentStatus(
            (bool) $status['live'],
            self::int($status['liveStoreViews']),
            (bool) $status['setUp'],
            self::int($status['revision']),
            array_map(
                static fn (mixed $fact): StatusFact => new StatusFact(
                    self::string(self::row($fact)['code']),
                    self::string(self::row($fact)['label']),
                    self::string(self::row($fact)['value'])
                ),
                array_values(self::row($status['facts']))
            ),
            $status['switchedOnAt'] === null ? null : self::int($status['switchedOnAt']),
            $status['setupFinishedAt'] === null ? null : self::int($status['setupFinishedAt']),
            $status['revisionSince'] === null ? null : self::int($status['revisionSince'])
        );
    }

    /**
     * A split of the fixture as the read model's, on a basis
     *
     * @param mixed $split
     * @param ChoiceBasis $basis
     * @return ChoiceSplitInterface
     */
    private static function split(mixed $split, ChoiceBasis $basis): ChoiceSplitInterface
    {
        $split = self::row($split);
        $decisions = $basis === ChoiceBasis::Decisions;

        return new ChoiceSplit(
            $basis,
            self::int($split['total']) - ($decisions ? self::int($split['noChoice']) : 0),
            self::int($split['acceptAll']),
            self::int($split['custom']),
            self::int($split['rejectAll']),
            $decisions ? 0 : self::int($split['noChoice']),
            self::int($split['acceptAllShare']),
            self::int($split['customShare']),
            self::int($split['rejectAllShare']),
            $decisions ? 0 : self::int($split['noChoiceShare']),
            self::int($split['privacySignal']),
            self::int($split['privacySignalShare'])
        );
    }

    /**
     * @param mixed $value
     * @return array<array-key, mixed>
     */
    private static function row(mixed $value): array
    {
        return is_array($value) ? $value : throw new \LogicException('An object of the fixture');
    }

    private static function int(mixed $value): int
    {
        return is_int($value) ? $value : throw new \LogicException('A whole number of the fixture');
    }

    private static function string(mixed $value): string
    {
        return is_string($value) ? $value : throw new \LogicException('A text of the fixture');
    }
}
