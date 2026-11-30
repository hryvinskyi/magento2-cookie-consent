<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Block\Widget;

use Hryvinskyi\CookieConsent\ViewModel\SettingsLink as SettingsLinkViewModel;
use Magento\Framework\View\Element\Template;
use Magento\Framework\View\Element\Template\Context;
use Magento\Widget\Block\BlockInterface;

/**
 * The "Cookie settings" link widget: a button, or a link when the merchant gave an address for visitors without
 * script, that opens the cookie settings from any content
 *
 * A thin block that hands its template the view model. The widget's `label` and `address` parameters are read by the
 * template and checked by the view model. The output is the same for every visitor and for every store.
 */
class SettingsLink extends Template implements BlockInterface
{
    /**
     * @var string
     */
    protected $_template = 'Hryvinskyi_CookieConsent::widget/settings-link.phtml';

    /**
     * @param Context $context
     * @param SettingsLinkViewModel $link
     * @param array<string,mixed> $data
     */
    public function __construct(Context $context, SettingsLinkViewModel $link, array $data = [])
    {
        parent::__construct($context, array_merge($data, ['link' => $link]));
    }
}
