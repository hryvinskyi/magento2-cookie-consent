<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Guard;

use Hryvinskyi\CookieConsent\Api\Data\Evidence;
use Hryvinskyi\CookieConsent\Api\Data\StorageKind;
use Hryvinskyi\CookieConsent\Api\VisitorConsentInterface;
use Hryvinskyi\CookieConsent\Model\Observation\ObservationReporterInterface;
use Hryvinskyi\CookieConsent\Model\Tracker\DeclaredMatcherInterface;

/**
 * A mode that guards: the `declared` and the `strict` mode, which differ only in what an undeclared cookie gets
 *
 * In this order:
 * 1. the session's own cookie and the consent cookie are written, whatever is declared;
 * 2. a cookie a declared tracker of kind cookie matches is written exactly when the visitor's consent allows the
 *    tracker's category; a tracker the platform cannot work without is written without asking, since its
 *    category is the essential one, which is never refused;
 * 3. any other name is reported to the inbox, as seen by the server on this request's path, and the mode's rule
 *    for an undeclared cookie decides.
 *
 * The matcher over the declared trackers is the one the inbox's reporter decides by: built once a request from the
 * module's cache, so a warm cache costs no query, and dropped by every policy change.
 */
class GuardedMode implements CookieModeInterface
{
    /**
     * @param ExemptNamesInterface $exempt
     * @param DeclaredMatcherInterface $declared
     * @param VisitorConsentInterface $consent
     * @param ObservationReporterInterface $reporter
     * @param RequestPathInterface $path
     * @param UnknownCookieRuleInterface $unknown what this mode does with an undeclared cookie
     */
    public function __construct(
        private readonly ExemptNamesInterface $exempt,
        private readonly DeclaredMatcherInterface $declared,
        private readonly VisitorConsentInterface $consent,
        private readonly ObservationReporterInterface $reporter,
        private readonly RequestPathInterface $path,
        private readonly UnknownCookieRuleInterface $unknown
    ) {
    }

    /**
     * @inheritDoc
     */
    public function allows(string $name, int $storeId): bool
    {
        if ($this->exempt->covers($name)) {
            return true;
        }

        $tracker = $this->declared->matcher()->match($name, StorageKind::Cookie);
        if ($tracker !== null) {
            return $tracker->isRequired() || $this->consent->current()->allows($tracker->getCategoryCode());
        }

        $this->reporter->report($storeId, [$name], StorageKind::Cookie, Evidence::Server, $this->path->current());

        return $this->unknown->allows($storeId);
    }
}
