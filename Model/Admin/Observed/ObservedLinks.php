<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Admin\Observed;

use Hryvinskyi\CookieConsent\Model\Admin\Declaration\DeclarationLinks;
use Hryvinskyi\CookieConsent\Model\Admin\Page\KeyedAdminUrlInterface;

/**
 * The addresses of the Observed page's endpoints, by the name its island knows each by, and the two pages it links to
 *
 * Every path is written with its route id, never a front name, since the admin checks an address's secret key against
 * the route id. Text help and the revision raise are the endpoints the Declaration page answers at as well. A link to
 * a page the signed-in admin may not open is null, so the island draws no link that leads to a refusal.
 */
class ObservedLinks
{
    public const PAGE_ROUTE = 'hryvinskyi_cookieconsent/observed/index';
    public const LIST_ROUTE = 'hryvinskyi_cookieconsent/observed/list';
    public const DECLARE_ROUTE = 'hryvinskyi_cookieconsent/observed/declare';
    public const DECLARE_MANY_ROUTE = 'hryvinskyi_cookieconsent/observed/declareMany';
    public const IGNORE_ROUTE = 'hryvinskyi_cookieconsent/observed/ignore';
    public const RESTORE_ROUTE = 'hryvinskyi_cookieconsent/observed/restore';
    public const UNDO_ROUTE = 'hryvinskyi_cookieconsent/observed/undo';
    public const REVIEW_ROUTE = 'hryvinskyi_cookieconsent/observed/review';
    public const START_COLLECTING_ROUTE = 'hryvinskyi_cookieconsent/observed/startCollecting';

    /** The configuration page, opened on the module's section */
    public const SETTINGS_ROUTE = 'adminhtml/system_config/edit';

    /** The section the configuration page opens on */
    public const SETTINGS_SECTION = 'hryvinskyi_cookie_consent';

    /** Where the configuration page scrolls to and which group it unfolds: the inbox's own settings */
    public const SETTINGS_FRAGMENT = 'hryvinskyi_cookie_consent_observations-link';

    /**
     * @param KeyedAdminUrlInterface $urlBuilder
     * @param ObservedPermissions $permissions
     */
    public function __construct(
        private readonly KeyedAdminUrlInterface $urlBuilder,
        private readonly ObservedPermissions $permissions
    ) {
    }

    /**
     * The endpoints' addresses, secret key included
     *
     * @return array{list: string, declare: string, declareMany: string, ignore: string, restore: string,
     *     undo: string, review: string, startCollecting: string, suggest: string, raise: string}
     */
    public function endpoints(): array
    {
        return [
            'list' => $this->urlBuilder->getUrl(self::LIST_ROUTE),
            'declare' => $this->urlBuilder->getUrl(self::DECLARE_ROUTE),
            'declareMany' => $this->urlBuilder->getUrl(self::DECLARE_MANY_ROUTE),
            'ignore' => $this->urlBuilder->getUrl(self::IGNORE_ROUTE),
            'restore' => $this->urlBuilder->getUrl(self::RESTORE_ROUTE),
            'undo' => $this->urlBuilder->getUrl(self::UNDO_ROUTE),
            'review' => $this->urlBuilder->getUrl(self::REVIEW_ROUTE),
            'startCollecting' => $this->urlBuilder->getUrl(self::START_COLLECTING_ROUTE),
            'suggest' => $this->urlBuilder->getUrl(DeclarationLinks::SUGGEST_ROUTE),
            'raise' => $this->urlBuilder->getUrl(DeclarationLinks::RAISE_ROUTE),
        ];
    }

    /**
     * The pages the island links to: the inbox's settings and the Declaration, each null when the admin may not open it
     *
     * The island adds `?tracker=<id>` to the Declaration's address to open a tracker there.
     *
     * @return array{settings: string|null, declaration: string|null}
     */
    public function pages(): array
    {
        return [
            'settings' => $this->permissions->mayOpenSettings()
                ? $this->urlBuilder->getUrl(self::SETTINGS_ROUTE, [
                    'section' => self::SETTINGS_SECTION,
                    '_fragment' => self::SETTINGS_FRAGMENT,
                ])
                : null,
            'declaration' => $this->permissions->mayOpenDeclaration()
                ? $this->urlBuilder->getUrl(DeclarationLinks::PAGE_ROUTE)
                : null,
        ];
    }
}
