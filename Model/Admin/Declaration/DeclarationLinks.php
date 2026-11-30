<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Admin\Declaration;

use Hryvinskyi\CookieConsent\Model\Admin\Page\KeyedAdminUrlInterface;

/**
 * The addresses of the Declaration page's endpoints, by the name its island knows each by
 *
 * Every path is written with its route id, never a front name, since the admin checks an address's secret key against
 * the route id. The revision raise is one endpoint every consent page that asks every visitor again shares.
 */
class DeclarationLinks
{
    public const PAGE_ROUTE = 'hryvinskyi_cookieconsent/declaration/index';
    public const CATEGORIES_ROUTE = 'hryvinskyi_cookieconsent/declaration/categories';
    public const ADD_ROUTE = 'hryvinskyi_cookieconsent/category/add';
    public const TEXTS_ROUTE = 'hryvinskyi_cookieconsent/category/texts';
    public const OFFERED_ROUTE = 'hryvinskyi_cookieconsent/category/offered';
    public const REORDER_ROUTE = 'hryvinskyi_cookieconsent/category/reorder';
    public const DELETE_ROUTE = 'hryvinskyi_cookieconsent/category/delete';
    public const RAISE_ROUTE = 'hryvinskyi_cookieconsent/revision/raise';
    public const TRACKERS_ROUTE = 'hryvinskyi_cookieconsent/declaration/trackers';
    public const SAVE_TRACKER_ROUTE = 'hryvinskyi_cookieconsent/tracker/save';
    public const REMOVE_TRACKER_ROUTE = 'hryvinskyi_cookieconsent/tracker/remove';
    public const SUGGEST_ROUTE = 'hryvinskyi_cookieconsent/texthelp/suggest';

    /**
     * @param KeyedAdminUrlInterface $urlBuilder
     */
    public function __construct(private readonly KeyedAdminUrlInterface $urlBuilder)
    {
    }

    /**
     * The endpoints' addresses, secret key included
     *
     * @return array{categories: string, add: string, texts: string, offered: string, reorder: string,
     *     delete: string, raise: string, trackers: string, saveTracker: string, removeTracker: string,
     *     suggest: string}
     */
    public function endpoints(): array
    {
        return [
            'categories' => $this->urlBuilder->getUrl(self::CATEGORIES_ROUTE),
            'add' => $this->urlBuilder->getUrl(self::ADD_ROUTE),
            'texts' => $this->urlBuilder->getUrl(self::TEXTS_ROUTE),
            'offered' => $this->urlBuilder->getUrl(self::OFFERED_ROUTE),
            'reorder' => $this->urlBuilder->getUrl(self::REORDER_ROUTE),
            'delete' => $this->urlBuilder->getUrl(self::DELETE_ROUTE),
            'raise' => $this->urlBuilder->getUrl(self::RAISE_ROUTE),
            'trackers' => $this->urlBuilder->getUrl(self::TRACKERS_ROUTE),
            'saveTracker' => $this->urlBuilder->getUrl(self::SAVE_TRACKER_ROUTE),
            'removeTracker' => $this->urlBuilder->getUrl(self::REMOVE_TRACKER_ROUTE),
            'suggest' => $this->urlBuilder->getUrl(self::SUGGEST_ROUTE),
        ];
    }
}
