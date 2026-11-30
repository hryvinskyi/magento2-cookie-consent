<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Admin\Overview;

use Hryvinskyi\AdminSetupWizard\Api\WizardUrlsInterface;
use Hryvinskyi\CookieConsent\Model\Admin\Page\KeyedAdminUrlInterface;
use Magento\Framework\AuthorizationInterface;

/**
 * The addresses the Overview page needs: its two endpoints, and the pages it links to
 *
 * Every path is written with its route id, never a front name, since the admin checks an address's secret key against
 * the route id. A page the signed-in admin may not open is no link at all (null), so the island draws no button that
 * would only lead to a refusal.
 */
class OverviewLinks
{
    public const CHOICES_ROUTE = 'hryvinskyi_cookieconsent/overview/choices';
    public const STATUS_ROUTE = 'hryvinskyi_cookieconsent/overview/status';
    public const SETUP_ROUTE = WizardUrlsInterface::ROUTE . 'index';
    public const OBSERVED_ROUTE = 'hryvinskyi_cookieconsent/observed/index';
    public const RECORDS_ROUTE = 'hryvinskyi_cookieconsent/records/index';
    public const SETTINGS_ROUTE = 'adminhtml/system_config/edit';

    /** The setup wizard of cookie consent */
    public const WIZARD_ID = 'cookie_consent';

    /** The configuration section of cookie consent */
    public const SETTINGS_SECTION = 'hryvinskyi_cookie_consent';

    private const SETUP_RESOURCE = 'Hryvinskyi_CookieConsent::setup';
    private const OBSERVED_RESOURCE = 'Hryvinskyi_CookieConsent::observed';
    private const RECORDS_RESOURCE = 'Hryvinskyi_CookieConsent::records';
    private const SETTINGS_RESOURCE = 'Hryvinskyi_CookieConsent::config';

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
     * @return array{choices: string, status: string}
     */
    public function endpoints(): array
    {
        return [
            'choices' => $this->urlBuilder->getUrl(self::CHOICES_ROUTE),
            'status' => $this->urlBuilder->getUrl(self::STATUS_ROUTE),
        ];
    }

    /**
     * The pages the Overview links to; null for one the admin may not open
     *
     * @return array{setup: string|null, observed: string|null, records: string|null, settings: string|null}
     */
    public function pages(): array
    {
        return [
            'setup' => $this->link(
                self::SETUP_RESOURCE,
                self::SETUP_ROUTE,
                [WizardUrlsInterface::WIZARD_PARAM => self::WIZARD_ID]
            ),
            'observed' => $this->link(self::OBSERVED_RESOURCE, self::OBSERVED_ROUTE, []),
            'records' => $this->link(self::RECORDS_RESOURCE, self::RECORDS_ROUTE, []),
            'settings' => $this->link(
                self::SETTINGS_RESOURCE,
                self::SETTINGS_ROUTE,
                ['section' => self::SETTINGS_SECTION]
            ),
        ];
    }

    /**
     * A page's address when the admin may open it
     *
     * @param string $resource
     * @param string $route
     * @param array<string,string> $params
     * @return string|null
     */
    private function link(string $resource, string $route, array $params): ?string
    {
        return $this->authorization->isAllowed($resource) ? $this->urlBuilder->getUrl($route, $params) : null;
    }
}
