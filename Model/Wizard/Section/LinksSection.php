<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Wizard\Section;

use Hryvinskyi\CookieConsent\Controller\Adminhtml\Declaration\Index as DeclarationIndex;
use Hryvinskyi\CookieConsent\Controller\Adminhtml\Overview\Index as OverviewIndex;
use Hryvinskyi\CookieConsent\Model\Admin\Declaration\DeclarationLinks;
use Hryvinskyi\CookieConsent\Model\Admin\Overview\OverviewLinks;
use Hryvinskyi\CookieConsent\Model\Admin\Page\AdminPageExistsInterface;
use Hryvinskyi\CookieConsent\Model\Admin\Page\KeyedAdminUrlInterface;
use Hryvinskyi\CookieConsent\Model\Wizard\DataSectionInterface;
use Magento\Framework\AuthorizationInterface;

/**
 * The cookie consent pages the wizard links to once it is saved, and from its steps:
 * `{"declaration": address or null, "observed": …, "overview": …}`
 *
 * Each address carries the session's secret key, so the browser cannot build it. A page that is not there, or that
 * the signed-in admin may not open, is null, and the wizard leaves out whatever would lead to it.
 */
class LinksSection implements DataSectionInterface
{
    public const KEY = 'links';

    /** Each linked page: its route, written with the route id, and the access rule that opens it */
    private const PAGES = [
        'declaration' => [DeclarationLinks::PAGE_ROUTE, DeclarationIndex::ADMIN_RESOURCE],
        'observed' => [OverviewLinks::OBSERVED_ROUTE, 'Hryvinskyi_CookieConsent::observed'],
        'overview' => [OverviewIndex::ROUTE, OverviewIndex::ADMIN_RESOURCE],
    ];

    /**
     * @param KeyedAdminUrlInterface $urlBuilder
     * @param AuthorizationInterface $authorization
     * @param AdminPageExistsInterface $pageExists
     */
    public function __construct(
        private readonly KeyedAdminUrlInterface $urlBuilder,
        private readonly AuthorizationInterface $authorization,
        private readonly AdminPageExistsInterface $pageExists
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
     * @return array<string, string|null>
     */
    public function getData(): array
    {
        $links = [];
        foreach (self::PAGES as $page => [$route, $resource]) {
            $links[$page] = $this->authorization->isAllowed($resource) && $this->pageExists->exists($route)
                ? $this->urlBuilder->getUrl($route)
                : null;
        }

        return $links;
    }
}
