<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Catalog;

use Hryvinskyi\CookieConsent\Api\Data\KnownTrackerInterface;
use Hryvinskyi\CookieConsent\Api\Data\TrackerInterface;
use Hryvinskyi\CookieConsent\Api\KnownTrackerFactoryInterface;
use Hryvinskyi\CookieConsent\Api\KnownTrackerSourceInterface;

/**
 * What this module itself stores in a visitor's browser, declared like anyone's
 *
 * The store sets them through this module, so the store is their provider, as for the platform's own trackers.
 *
 * The declaration is honest about it, and the browser's sweep removes whatever a withdrawn category's patterns match
 * unless a more specific declared tracker claims the name: these exact patterns keep the consent cookie, the
 * receipts not yet acknowledged and the runtime's session memories out of any wildcard's reach. All of them are
 * required and necessary: without them a visitor's choice is lost, its proof is never sent, or the same names, rules
 * and visits are reported again and again. The entries are the module's own names a visitor's browser may hold,
 * read when they are asked for, so the consent cookie is declared under its configured name; the cookies and keys
 * only test mode writes are not declared, since no visitor but a tester ever holds them.
 */
class OwnTrackers implements KnownTrackerSourceInterface
{
    private const CODE = 'consent';
    private const LABEL = 'Cookie Consent';
    public const PROVIDER = TrackerInterface::PROVIDER_STORE;
    private const NECESSARY = KnownTrackerInterface::ESSENTIAL_CATEGORY_CODE;

    /**
     * @param KnownTrackerFactoryInterface $factory
     * @param OwnStorageNamesInterface $names
     */
    public function __construct(
        private readonly KnownTrackerFactoryInterface $factory,
        private readonly OwnStorageNamesInterface $names
    ) {
    }

    /**
     * @inheritDoc
     */
    public function getCode(): string
    {
        return self::CODE;
    }

    /**
     * @inheritDoc
     */
    public function getLabel(): string
    {
        return self::LABEL;
    }

    /**
     * @inheritDoc
     */
    public function trackers(): array
    {
        $entries = [];
        foreach ($this->names->declared() as $own) {
            $entries[] = $this->factory->create(
                $own['name'],
                $own['kind'],
                self::NECESSARY,
                self::PROVIDER,
                '',
                $own['purpose'],
                $own['retention'],
                true
            );
        }

        return $entries;
    }
}
