<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Observer;

use Hryvinskyi\CookieConsent\Api\ConsentActivityInterface;
use Hryvinskyi\CookieConsent\Api\Exception\PolicyUnavailableException;
use Hryvinskyi\CookieConsent\Api\StorefrontPolicyInterface;
use Hryvinskyi\CookieConsent\Model\Request\CurrentStoreInterface;
use Hryvinskyi\CookieConsent\Model\Runtime\Delivery\RuntimeElementInterface;
use Magento\Framework\Event\Observer;
use Magento\Framework\Event\ObserverInterface;
use Magento\Framework\View\LayoutInterface;
use Psr\Log\LoggerInterface;

/**
 * Adds the module's storefront handle to a page where the module manages consent for the request and can print it
 *
 * Every storefront block of the module lives in that handle, so no block carries a condition of its own. With the
 * module not managing consent for the request, the one activity question is all that runs. With it managing
 * consent — on for the store, or a test request — the handle is added only when the store's policy and runtime are
 * both available: otherwise nothing of the module is printed, and one critical line says why (the runtime element's
 * own line names what it lacks). Whether the runtime is available is the answer of the store's delivery mode, the
 * same one that builds the runtime element in the head. A runtime element that cannot be built leaves the page
 * without the module and logs one critical line, so no consent failure ever fails the page itself.
 */
class AddActiveHandle implements ObserverInterface
{
    public const HANDLE = 'hryvinskyi_cookie_consent_active';

    /**
     * @param CurrentStoreInterface $currentStore
     * @param ConsentActivityInterface $activity
     * @param StorefrontPolicyInterface $policies
     * @param RuntimeElementInterface $runtimeElement
     * @param LoggerInterface $logger
     */
    public function __construct(
        private readonly CurrentStoreInterface $currentStore,
        private readonly ConsentActivityInterface $activity,
        private readonly StorefrontPolicyInterface $policies,
        private readonly RuntimeElementInterface $runtimeElement,
        private readonly LoggerInterface $logger
    ) {
    }

    /**
     * Add the handle to the layout being loaded
     *
     * @param Observer $observer
     * @return void
     */
    public function execute(Observer $observer): void
    {
        $storeId = $this->currentStore->id();
        if (!$this->activity->isActive($storeId)) {
            return;
        }
        $layout = $observer->getEvent()->getData('layout');
        if (!$layout instanceof LayoutInterface) {
            return;
        }
        try {
            $this->policies->forStore($storeId);
        } catch (PolicyUnavailableException $e) {
            $this->logger->critical(
                'Cookie consent is not printed: the store\'s policy is unavailable.',
                ['store' => $storeId, 'exception' => $e]
            );

            return;
        }
        try {
            $element = $this->runtimeElement->forStore($storeId);
        } catch (\Exception $e) {
            $this->logger->critical(
                'Cookie consent is not printed: the runtime element cannot be built.',
                ['store' => $storeId, 'exception' => $e]
            );

            return;
        }
        if ($element === null) {
            return;
        }
        $layout->getUpdate()->addHandle(self::HANDLE);
    }
}
