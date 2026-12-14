<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Check;

use Hryvinskyi\CookieConsent\Api\Data\StorageKind;

/**
 * Picks the names that need consent out of what check reports listed
 *
 * @phpstan-import-type CheckObservation from CheckRun
 * @phpstan-type OptionalSighting array{names: list<string>, undeclared: list<string>, pages: list<string>}
 */
class OptionalNames
{
    /** Which list of a report holds names of which storage kind */
    private const KINDS = [
        'cookies' => StorageKind::Cookie,
        'local' => StorageKind::LocalStorage,
        'session' => StorageKind::SessionStorage,
    ];

    /**
     * @param CheckClassifierInterface $classifier
     */
    public function __construct(private readonly CheckClassifierInterface $classifier)
    {
    }

    /**
     * The names of one report that need consent, by list
     *
     * @param int $storeId
     * @param CheckObservation $report
     * @return array{cookies: list<string>, local: list<string>, session: list<string>}
     */
    public function ofReport(int $storeId, array $report): array
    {
        $optional = ['cookies' => [], 'local' => [], 'session' => []];
        foreach (self::KINDS as $list => $kind) {
            foreach ($report[$list] as $name) {
                if ($this->classifier->classify($storeId, $name, $kind)->needsConsent()) {
                    $optional[$list][] = $name;
                }
            }
        }

        return $optional;
    }

    /**
     * Every name that needs consent across reports, which of them no tracker declares, and the pages they were on
     *
     * @param int $storeId
     * @param list<CheckObservation> $reports
     * @return OptionalSighting
     */
    public function across(int $storeId, array $reports): array
    {
        return $this->collect($storeId, $reports, static fn (NameClass $class): bool => $class->needsConsent());
    }

    /**
     * Every name across reports that must not be set before a choice, which of them no tracker declares, and the
     * pages they were on; a name of a category the store grants before a decision is not among them
     *
     * @param int $storeId
     * @param list<CheckObservation> $reports
     * @return OptionalSighting
     */
    public function heldBackAcross(int $storeId, array $reports): array
    {
        return $this->collect(
            $storeId,
            $reports,
            static fn (NameClass $class): bool => $class->heldBackBeforeDecision()
        );
    }

    /**
     * The names across reports whose class the predicate keeps, which of them no tracker declares, and their pages
     *
     * @param int $storeId
     * @param list<CheckObservation> $reports
     * @param callable(NameClass): bool $keeps
     * @return OptionalSighting
     */
    private function collect(int $storeId, array $reports, callable $keeps): array
    {
        $names = [];
        $undeclared = [];
        $pages = [];
        foreach ($reports as $report) {
            foreach (self::KINDS as $list => $kind) {
                foreach ($report[$list] as $name) {
                    $class = $this->classifier->classify($storeId, $name, $kind);
                    if (!$keeps($class)) {
                        continue;
                    }
                    $names[$name] = $name;
                    $pages[$report['page']] = $report['page'];
                    if ($class === NameClass::Undeclared) {
                        $undeclared[$name] = $name;
                    }
                }
            }
        }

        return [
            'names' => array_values($names),
            'undeclared' => array_values($undeclared),
            'pages' => array_values($pages),
        ];
    }
}
