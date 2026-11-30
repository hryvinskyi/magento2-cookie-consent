<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\ViewModel;

use Magento\Framework\Escaper;
use Magento\Framework\View\Element\Block\ArgumentInterface;

/**
 * Hands the cookie settings link widget what it prints: its label, and the address a visitor without script lands on
 *
 * Both come from what a merchant typed into the widget, so each is checked here: an empty label is the phrase the
 * module words, and an address is kept only when it is an http or https address with a host, or a path on this
 * shop; anything else (a script address, a protocol-relative one) is no address at all and the widget prints a
 * button instead of a link. Nothing here depends on the visitor.
 */
class SettingsLink implements ArgumentInterface
{
    /** An http or https address with a host, or a path on this shop that does not start a second slash */
    private const ADDRESS = '#\A(?:https?://[^/?\#\s]\S*|/(?!/)\S*)\z#i';

    /**
     * @param Escaper $escaper
     */
    public function __construct(private readonly Escaper $escaper)
    {
    }

    /**
     * The escaper the template prints every value through
     *
     * @return Escaper
     */
    public function escaper(): Escaper
    {
        return $this->escaper;
    }

    /**
     * The link's text: what the merchant wrote, else the phrase "Cookie settings"
     *
     * @param string $given
     * @return string
     */
    public function label(string $given): string
    {
        $label = trim($given);

        return $label !== '' ? $label : (string) __('Cookie settings');
    }

    /**
     * The address the link goes to for a visitor without script
     *
     * What the merchant wrote when it is a usable address, else empty.
     *
     * @param string $given
     * @return string
     */
    public function address(string $given): string
    {
        $address = trim($given);

        return preg_match(self::ADDRESS, $address) === 1 ? $address : '';
    }
}
