<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Unit\Controller\Adminhtml\TextHelp;

use Hryvinskyi\CookieConsent\Controller\Adminhtml\TextHelp\Translate;

/**
 * The translate action with its access check exposed
 */
class GuardedTranslate extends Translate
{
    /**
     * Ask whether the action is allowed
     *
     * @return bool
     */
    public function allowed(): bool
    {
        return $this->_isAllowed();
    }
}
