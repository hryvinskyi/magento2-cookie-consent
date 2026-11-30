<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Admin\Records;

use Hryvinskyi\AdminSetupWizard\Api\WizardUrlsInterface;
use Hryvinskyi\CookieConsent\Model\Admin\Page\KeyedAdminUrlInterface;
use Magento\Framework\AuthorizationInterface;

/**
 * The addresses the Records page needs: its endpoints, and the page its notice links to
 *
 * Every path is written with its route id, never a front name, since the admin checks an address's secret key against
 * the route id. An endpoint the signed-in admin may not call is still listed (the endpoint refuses it); the page
 * draws no control for it. The link to the setup wizard, where the record settings are changed, is null for an admin
 * who may not open the wizard. The wizard opens on its first step: it takes no step in its address.
 */
class RecordsLinks
{
    public const INDEX_ROUTE = 'hryvinskyi_cookieconsent/records/index';
    public const SEARCH_ROUTE = 'hryvinskyi_cookieconsent/records/search';
    public const FIND_ROUTE = 'hryvinskyi_cookieconsent/records/find';
    public const DETAIL_ROUTE = 'hryvinskyi_cookieconsent/records/detail';
    public const PDF_ROUTE = 'hryvinskyi_cookieconsent/records/pdf';
    public const DELETE_ROUTE = 'hryvinskyi_cookieconsent/records/delete';
    public const EXPORT_START_ROUTE = 'hryvinskyi_cookieconsent/records/exportStart';
    public const EXPORT_STATUS_ROUTE = 'hryvinskyi_cookieconsent/records/exportStatus';
    public const EXPORT_CANCEL_ROUTE = 'hryvinskyi_cookieconsent/records/exportCancel';
    public const EXPORT_DOWNLOAD_ROUTE = 'hryvinskyi_cookieconsent/records/exportDownload';
    public const RULES_ROUTE = WizardUrlsInterface::ROUTE . 'index';

    /** The setup wizard of cookie consent */
    public const WIZARD_ID = 'cookie_consent';

    private const SETUP_RESOURCE = 'Hryvinskyi_CookieConsent::setup';

    /**
     * @param KeyedAdminUrlInterface $urlBuilder
     * @param AuthorizationInterface $authorization
     */
    public function __construct(
        private readonly KeyedAdminUrlInterface $urlBuilder,
        private readonly AuthorizationInterface $authorization
    ) {
    }

    /**
     * The endpoints' addresses, by the name the island knows each by
     *
     * @return array<string, string>
     */
    public function endpoints(): array
    {
        $routes = [
            'search' => self::SEARCH_ROUTE,
            'find' => self::FIND_ROUTE,
            'detail' => self::DETAIL_ROUTE,
            'pdf' => self::PDF_ROUTE,
            'delete' => self::DELETE_ROUTE,
            'exportStart' => self::EXPORT_START_ROUTE,
            'exportStatus' => self::EXPORT_STATUS_ROUTE,
            'exportCancel' => self::EXPORT_CANCEL_ROUTE,
            'exportDownload' => self::EXPORT_DOWNLOAD_ROUTE,
        ];

        return array_map(fn (string $route): string => $this->urlBuilder->getUrl($route), $routes);
    }

    /**
     * The pages the Records page links to; null for one the admin may not open
     *
     * @return array{rules: string|null}
     */
    public function pages(): array
    {
        return [
            'rules' => $this->authorization->isAllowed(self::SETUP_RESOURCE)
                ? $this->urlBuilder->getUrl(self::RULES_ROUTE, [WizardUrlsInterface::WIZARD_PARAM => self::WIZARD_ID])
                : null,
        ];
    }
}
