<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Observer\Adminhtml;

use Hryvinskyi\CookieConsent\Model\PolicyChange\SettingsScopeChange;
use Magento\Framework\Event\Observer;
use Magento\Framework\Event\ObserverInterface;
use Magento\Store\Model\Information;

/**
 * Announces a saved change of the store's name for the stores of the saved scope
 *
 * The cookie list names the store by it as the provider of the store's own trackers when the module's own setting
 * names none. A save of the section that leaves the name as it was announces nothing, so the cached pages stay.
 * The platform dispatches the event after the save committed, with the paths whose value changed.
 */
class AnnounceStoreNameChange implements ObserverInterface
{
    /**
     * @param SettingsScopeChange $scopeChange
     */
    public function __construct(private readonly SettingsScopeChange $scopeChange)
    {
    }

    /**
     * @inheritDoc
     */
    public function execute(Observer $observer): void
    {
        $event = $observer->getEvent();
        $changed = $event->getData('changed_paths');
        if (!is_array($changed) || !in_array(Information::XML_PATH_STORE_INFO_NAME, $changed, true)) {
            return;
        }
        $this->scopeChange->announce($this->text($event->getData('website')), $this->text($event->getData('store')));
    }

    /**
     * An event value as text; anything that is not a scalar is empty
     *
     * @param mixed $value
     * @return string
     */
    private function text(mixed $value): string
    {
        return is_scalar($value) ? trim((string) $value) : '';
    }
}
