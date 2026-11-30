<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Wizard\Item;

use Hryvinskyi\AdminSetupWizard\Api\DraftItemProviderInterface;
use Hryvinskyi\AdminSetupWizard\Api\ScopeTreeInterface;
use Hryvinskyi\CookieConsent\Controller\Adminhtml\Check\Inspect;
use Hryvinskyi\CookieConsent\Controller\Adminhtml\Check\Latest;
use Hryvinskyi\CookieConsent\Controller\Adminhtml\Check\Start;
use Hryvinskyi\CookieConsent\Controller\Adminhtml\Check\Status;
use Hryvinskyi\CookieConsent\Controller\Adminhtml\Check\Stop;
use Hryvinskyi\CookieConsent\Model\Check\CheckRefusedException;
use Hryvinskyi\CookieConsent\Model\Check\CheckStatusView;
use Hryvinskyi\CookieConsent\Model\Check\LatestCheckInterface;
use Hryvinskyi\CookieConsent\Model\Store\StorefrontStoresInterface;
use Magento\Framework\AuthorizationInterface;

/**
 * The consent wizard's `check` item: the storefront check's endpoints, and the newest finished check of each store view
 *
 * The check stores nothing of the wizard's, so the item is never pending and the page never saves it; it is an item
 * so that its endpoints reach the page as addresses of the current session, renewed after the person signs in again.
 * Any setup user gets the item; the endpoints themselves keep to the storefront check's own access rule, and a user
 * without it gets `allowed: false` and no runs.
 *
 * Slice: `{"allowed": bool, "runs": [{"store": "store:1", "run": status or null}]}`, one entry per storefront store
 * view, each run as the status endpoint presents it.
 *
 * @phpstan-import-type CheckStatusShape from CheckStatusView
 */
class CheckItem implements DraftItemProviderInterface
{
    public const ID = 'check';
    public const ACL_RESOURCE = 'Hryvinskyi_CookieConsent::setup';

    /**
     * @param AuthorizationInterface $authorization
     * @param StorefrontStoresInterface $storefrontStores
     * @param LatestCheckInterface $latestCheck
     */
    public function __construct(
        private readonly AuthorizationInterface $authorization,
        private readonly StorefrontStoresInterface $storefrontStores,
        private readonly LatestCheckInterface $latestCheck
    ) {
    }

    /**
     * @inheritDoc
     */
    public function getId(): string
    {
        return self::ID;
    }

    /**
     * @inheritDoc
     */
    public function getAclResource(): string
    {
        return self::ACL_RESOURCE;
    }

    /**
     * @inheritDoc
     */
    public function getEndpoints(): array
    {
        return [
            'start' => Start::ROUTE,
            'inspect' => Inspect::ROUTE,
            'status' => Status::ROUTE,
            'stop' => Stop::ROUTE,
            'latest' => Latest::ROUTE,
        ];
    }

    /**
     * @inheritDoc
     *
     * @return array{allowed: bool, runs: list<array{store: string, run: CheckStatusShape|null}>}
     */
    public function state(): array
    {
        if (!$this->authorization->isAllowed(Start::ADMIN_RESOURCE)) {
            return ['allowed' => false, 'runs' => []];
        }

        $runs = [];
        foreach ($this->storefrontStores->ids() as $storeId) {
            try {
                $runs[] = [
                    'store' => ScopeTreeInterface::STORE_PREFIX . $storeId,
                    'run' => $this->latestCheck->latest($storeId),
                ];
            } catch (CheckRefusedException) {
                continue;
            }
        }

        return ['allowed' => true, 'runs' => $runs];
    }
}
