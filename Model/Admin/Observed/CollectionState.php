<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Admin\Observed;

use Hryvinskyi\AdminSetupWizard\Api\Data\ScopedValuesInterface;
use Hryvinskyi\AdminSetupWizard\Api\Data\ScopeType;
use Hryvinskyi\AdminSetupWizard\Api\ScopedValuesReaderInterface;
use Hryvinskyi\AdminSetupWizard\Api\ScopeTreeInterface;
use Hryvinskyi\CookieConsent\Model\Config\BrowserReportSettingsInterface;
use Hryvinskyi\CookieConsent\Model\Config\ObservationSettings;
use Hryvinskyi\CookieConsent\Model\Config\ObservationSettingsInterface;

/**
 * Whether the inbox collects names, from how many visits, and how long it keeps a name, as the Observed page shows it
 *
 * `{"on", "sampleEvery", "keepDays"}`. Collection is set per website: it is on while at least one website collects,
 * reading each website's own value, else the default scope's, else the shipped one. `sampleEvery` is the one visit
 * in so many that reports: 1 for every visit, 10 for one in ten, 0 when no browser reports.
 */
class CollectionState
{
    /** The setting that switches collection on, set per website */
    public const PATH = ObservationSettings::XML_PATH_ENABLED;

    /** The value of the setting that collects */
    public const ON = '1';

    /**
     * @param ScopedValuesReaderInterface $scopedValues
     * @param BrowserReportSettingsInterface $reports
     * @param ObservationSettingsInterface $settings
     */
    public function __construct(
        private readonly ScopedValuesReaderInterface $scopedValues,
        private readonly BrowserReportSettingsInterface $reports,
        private readonly ObservationSettingsInterface $settings
    ) {
    }

    /**
     * The collection as the page shows it
     *
     * @return array{on: bool, sampleEvery: int, keepDays: int}
     */
    public function state(): array
    {
        $values = $this->values();
        $websites = $this->websites($values);
        $on = $websites === []
            ? $this->collects($values->getEffective(self::PATH, ScopeType::Website, ScopeTreeInterface::DEFAULT_SCOPE))
            : array_filter(
                array_keys($websites),
                fn (string $scope): bool => $this->collects(
                    $values->getEffective(self::PATH, ScopeType::Website, $scope)
                )
            ) !== [];

        return [
            'on' => $on,
            'sampleEvery' => $this->sampleEvery($this->reports->getSample()),
            'keepDays' => $this->settings->getKeepDays(),
        ];
    }

    /**
     * The names of the websites whose own value keeps collection off, whatever the default scope says
     *
     * @return list<string>
     */
    public function offWebsites(): array
    {
        $values = $this->values();
        $websites = $this->websites($values);
        $off = [];
        foreach ($values->getOwn(self::PATH, ScopeType::Website) as $scope => $value) {
            if (isset($websites[$scope]) && !$this->collects($value)) {
                $off[] = $websites[$scope];
            }
        }

        return $off;
    }

    /**
     * The one visit in so many that reports: 0 when none does, 1 for every visit
     *
     * @param float $sample the share of visits that report, from 0 to 1
     * @return int
     */
    public function sampleEvery(float $sample): int
    {
        return $sample <= 0.0 ? 0 : max(1, (int) round(1 / $sample));
    }

    /**
     * The values of the setting across the default scope and every website
     *
     * @return ScopedValuesInterface
     */
    private function values(): ScopedValuesInterface
    {
        return $this->scopedValues->read([self::PATH], ScopeType::Website);
    }

    /**
     * The websites of the tree: their names by scope id
     *
     * @param ScopedValuesInterface $values
     * @return array<string, string>
     */
    private function websites(ScopedValuesInterface $values): array
    {
        $websites = [];
        foreach ($values->getScopes() as $scope) {
            if ($scope['type'] === ScopeType::Website->value) {
                $websites[$scope['id']] = $scope['name'];
            }
        }

        return $websites;
    }

    /**
     * Whether a stored value of the setting collects
     *
     * @param string|null $value
     * @return bool
     */
    private function collects(?string $value): bool
    {
        return $value !== null && trim($value) === self::ON;
    }
}
