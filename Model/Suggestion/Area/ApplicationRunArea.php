<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Suggestion\Area;

use Magento\Framework\App\State;
use Magento\Framework\Exception\LocalizedException;

/**
 * Reads the area from the application state, which reports an emulated area while the emulation lasts
 *
 * A state with no area set either throws (the platform's own) or answers null (the integration framework's); both
 * read as no area.
 */
class ApplicationRunArea implements RunAreaInterface
{
    /**
     * @param State $appState
     */
    public function __construct(private readonly State $appState)
    {
    }

    /**
     * @inheritDoc
     */
    public function code(): string
    {
        try {
            $code = $this->appState->getAreaCode();
        } catch (LocalizedException) {
            return '';
        }

        return (string) $code;
    }
}
