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

/**
 * Announces a saved change of the module's settings for the stores of the saved scope
 *
 * The platform dispatches the event after the save committed; it names the scope by a website and a store view,
 * each empty unless that scope was saved.
 */
class AnnounceSettingsChange implements ObserverInterface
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
