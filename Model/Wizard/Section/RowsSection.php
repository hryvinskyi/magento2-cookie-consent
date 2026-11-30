<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Wizard\Section;

use Hryvinskyi\CookieConsent\Api\BlockingRuleSourceDescriptionInterface;
use Hryvinskyi\CookieConsent\Api\BlockingRuleSourceInterface;
use Hryvinskyi\CookieConsent\Api\Data\RuleSourceDescriptionInterface;
use Hryvinskyi\CookieConsent\Api\Data\TagManagementInterface;
use Hryvinskyi\CookieConsent\Api\Wizard\ContributedRuleSwitchInterface;
use Hryvinskyi\CookieConsent\Model\Rule\ManagedRowsInterface;
use Hryvinskyi\CookieConsent\Model\Store\StorefrontStoresInterface;
use Hryvinskyi\CookieConsent\Model\Wizard\ContributedRuleSwitches;
use Hryvinskyi\CookieConsent\Model\Wizard\DataSectionInterface;
use Hryvinskyi\CookieConsent\Model\Wizard\RuleSourceCodes;
use Hryvinskyi\CookieConsent\Model\Wizard\SettingFlags;
use Psr\Log\LoggerInterface;

/**
 * The `rows` section: the contributed rule rows of the Blocking step, keyed by source code, in pool order
 *
 * Each row carries what the module declared — title, provider, kind, addresses, the switch setting with its on and
 * off values, the category setting, the fallback settings (null when there are none), the enabled keys, the off
 * note — and how the step may show it:
 * - when the source describes itself, the row's title and status come from its description on the first storefront
 *   store view (`status` and `reason` are null otherwise, or when the description fails, which is logged);
 * - `managedBy` and `managedNote` name the module that loads the row's tags itself on any store view, the first one
 *   found: the row's settings are default-scope settings, so a switch would change store views whose tags another
 *   module loads;
 * - `readOnly` and `readOnlyReason`: `managed` when a module manages the tags (it wins), `switched_off` when one of
 *   the enabled settings is off at the default scope, otherwise editable with no reason.
 *
 * @phpstan-type Row array{
 *     source: string,
 *     title: string,
 *     provider: string,
 *     kind: string,
 *     addresses: list<string>,
 *     status: string|null,
 *     reason: string|null,
 *     switchSetting: string,
 *     onValue: string,
 *     offValue: string,
 *     offNote: string,
 *     categorySetting: string,
 *     switchFallback: string|null,
 *     categoryFallback: string|null,
 *     enabled: list<string>,
 *     managedBy: string|null,
 *     managedNote: string|null,
 *     readOnly: bool,
 *     readOnlyReason: string|null
 * }
 */
class RowsSection implements DataSectionInterface
{
    public const KEY = 'rows';

    /**
     * Another module loads the row's tags itself
     */
    public const READ_ONLY_MANAGED = 'managed';

    /**
     * One of the row's enabled settings is off
     */
    public const READ_ONLY_SWITCHED_OFF = 'switched_off';

    /**
     * @param ContributedRuleSwitches $switches
     * @param RuleSourceCodes $ruleSources
     * @param ManagedRowsInterface $managedRows
     * @param StorefrontStoresInterface $storefrontStores
     * @param SettingFlags $settingFlags
     * @param LoggerInterface $logger
     */
    public function __construct(
        private readonly ContributedRuleSwitches $switches,
        private readonly RuleSourceCodes $ruleSources,
        private readonly ManagedRowsInterface $managedRows,
        private readonly StorefrontStoresInterface $storefrontStores,
        private readonly SettingFlags $settingFlags,
        private readonly LoggerInterface $logger
    ) {
    }

    /**
     * @inheritDoc
     */
    public function getKey(): string
    {
        return self::KEY;
    }

    /**
     * @inheritDoc
     *
     * @return array<string, Row>
     */
    public function getData(): array
    {
        $rows = $this->switches->rows();
        if ($rows === []) {
            return [];
        }

        $storeIds = $this->storefrontStores->ids();
        $sources = $this->ruleSources->byCode();
        $data = [];
        foreach ($rows as $row) {
            $data[$row->getSource()] = $this->row($row, $sources[$row->getSource()] ?? null, $storeIds);
        }

        return $data;
    }

    /**
     * One row as the step reads it
     *
     * @param ContributedRuleSwitchInterface $row
     * @param BlockingRuleSourceInterface|null $source
     * @param list<int> $storeIds
     * @return Row
     * @throws \Exception the row's settings cannot be read
     */
    private function row(
        ContributedRuleSwitchInterface $row,
        ?BlockingRuleSourceInterface $source,
        array $storeIds
    ): array {
        $addresses = $row->getAddresses();
        $enabled = $this->settingFlags->allOn($row->getEnabledSettings());
        $description = $this->description($row, $source, $storeIds[0] ?? null);
        $management = $this->management($addresses, $storeIds);
        $readOnlyReason = match (true) {
            $management !== null => self::READ_ONLY_MANAGED,
            !$enabled => self::READ_ONLY_SWITCHED_OFF,
            default => null,
        };

        return [
            'source' => $row->getSource(),
            'title' => $description?->getLabel() ?? $row->getTitle(),
            'provider' => $row->getProvider(),
            'kind' => $row->getKind(),
            'addresses' => $addresses,
            'status' => $description?->getStatus()->value,
            'reason' => $description?->getReason(),
            'switchSetting' => $row->getSwitchSetting(),
            'onValue' => $row->getOnValue(),
            'offValue' => $row->getOffValue(),
            'offNote' => $row->getOffNote(),
            'categorySetting' => $row->getCategorySetting(),
            'switchFallback' => $this->keyOrNull($row->getSwitchFallbackSetting()),
            'categoryFallback' => $this->keyOrNull($row->getCategoryFallbackSetting()),
            'enabled' => $row->getEnabledSettings(),
            'managedBy' => $management?->getManagedBy(),
            'managedNote' => $management?->getNote(),
            'readOnly' => $readOnlyReason !== null,
            'readOnlyReason' => $readOnlyReason,
        ];
    }

    /**
     * What the source says it does on the store view; null when it does not describe itself or fails to
     *
     * @param ContributedRuleSwitchInterface $row
     * @param BlockingRuleSourceInterface|null $source
     * @param int|null $storeId
     * @return RuleSourceDescriptionInterface|null
     */
    private function description(
        ContributedRuleSwitchInterface $row,
        ?BlockingRuleSourceInterface $source,
        ?int $storeId
    ): ?RuleSourceDescriptionInterface {
        if (!$source instanceof BlockingRuleSourceDescriptionInterface || $storeId === null) {
            return null;
        }

        try {
            return $source->describe($storeId);
        } catch (\Throwable $failure) {
            $this->logger->error(
                'A contributed rule row of the consent wizard is shown without its description: the source failed '
                . 'to describe itself: ' . $row->getSource(),
                ['row' => $row->getSource(), 'exception' => $failure]
            );

            return null;
        }
    }

    /**
     * The first management one of the addresses covers on any of the store views; null when none does
     *
     * @param list<string> $addresses
     * @param list<int> $storeIds
     * @return TagManagementInterface|null
     */
    private function management(array $addresses, array $storeIds): ?TagManagementInterface
    {
        foreach ($storeIds as $storeId) {
            $management = $this->managedRows->managementFor($addresses, $storeId);
            if ($management !== null) {
                return $management;
            }
        }

        return null;
    }

    /**
     * A setting key, or null for none
     *
     * @param string $key
     * @return string|null
     */
    private function keyOrNull(string $key): ?string
    {
        return $key === '' ? null : $key;
    }
}
