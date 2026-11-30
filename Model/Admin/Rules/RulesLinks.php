<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Admin\Rules;

use Hryvinskyi\AdminSetupWizard\Api\WizardUrlsInterface;
use Hryvinskyi\CookieConsent\Model\Admin\Page\KeyedAdminUrlInterface;
use Magento\Framework\AuthorizationInterface;

/**
 * The addresses the Blocking rules page needs: its endpoints, and the pages it links to
 *
 * Every path is written with its route id, never a front name, since the admin checks an address's secret key against
 * the route id. A page the signed-in admin may not open is no link at all (null), so the island draws no link that
 * would only lead to a refusal. The setup wizard opens on its first step: it takes no step in its address.
 */
class RulesLinks
{
    public const PAGE_ROUTE = 'hryvinskyi_cookieconsent/rules/index';
    public const LIST_ROUTE = 'hryvinskyi_cookieconsent/rules/list';
    public const SAVE_ROUTE = 'hryvinskyi_cookieconsent/rules/save';
    public const TOGGLE_ROUTE = 'hryvinskyi_cookieconsent/rules/toggle';
    public const CATEGORY_ROUTE = 'hryvinskyi_cookieconsent/rules/category';
    public const DELETE_ROUTE = 'hryvinskyi_cookieconsent/rules/delete';
    public const SETUP_ROUTE = WizardUrlsInterface::ROUTE . 'index';
    public const OBSERVED_ROUTE = 'hryvinskyi_cookieconsent/observed/index';

    /** The setup wizard of cookie consent */
    public const WIZARD_ID = 'cookie_consent';

    private const SETUP_RESOURCE = 'Hryvinskyi_CookieConsent::setup';
    private const OBSERVED_RESOURCE = 'Hryvinskyi_CookieConsent::observed';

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
     * The endpoints' addresses, secret key included
     *
     * @return array{list: string, save: string, toggle: string, category: string, delete: string}
     */
    public function endpoints(): array
    {
        return [
            'list' => $this->urlBuilder->getUrl(self::LIST_ROUTE),
            'save' => $this->urlBuilder->getUrl(self::SAVE_ROUTE),
            'toggle' => $this->urlBuilder->getUrl(self::TOGGLE_ROUTE),
            'category' => $this->urlBuilder->getUrl(self::CATEGORY_ROUTE),
            'delete' => $this->urlBuilder->getUrl(self::DELETE_ROUTE),
        ];
    }

    /**
     * The pages the Blocking rules page links to; null for one the admin may not open
     *
     * @return array{setup: string|null, observed: string|null}
     */
    public function pages(): array
    {
        return [
            'setup' => $this->authorization->isAllowed(self::SETUP_RESOURCE)
                ? $this->urlBuilder->getUrl(self::SETUP_ROUTE, [WizardUrlsInterface::WIZARD_PARAM => self::WIZARD_ID])
                : null,
            'observed' => $this->authorization->isAllowed(self::OBSERVED_RESOURCE)
                ? $this->urlBuilder->getUrl(self::OBSERVED_ROUTE)
                : null,
        ];
    }
}
