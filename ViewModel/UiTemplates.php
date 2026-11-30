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
 * What the banner's and the trigger's templates need to print their markup: the escaper for their fixed wording
 *
 * The templates are the same for every visitor and hold no store data; every configurable text and the look come
 * from the options the UI modules read, so nothing else is handed over here.
 */
class UiTemplates implements ArgumentInterface
{
    /**
     * @param Escaper $escaper
     */
    public function __construct(
        private readonly Escaper $escaper
    ) {
    }

    /**
     * The escaper the templates print their fixed wording through
     *
     * @return Escaper
     */
    public function escaper(): Escaper
    {
        return $this->escaper;
    }
}
