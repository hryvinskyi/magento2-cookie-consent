<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Runtime;

use Magento\Framework\App\State;
use Magento\Framework\App\View\Deployment\Version;
use Magento\Framework\View\DesignInterface;

/**
 * The platform's application state, current design and deployed static-content version
 */
class ViewContext implements ViewContextInterface
{
    /**
     * @param State $state
     * @param DesignInterface $design
     * @param Version $version
     */
    public function __construct(
        private readonly State $state,
        private readonly DesignInterface $design,
        private readonly Version $version
    ) {
    }

    /**
     * @inheritDoc
     */
    public function isDeveloperMode(): bool
    {
        return $this->state->getMode() === State::MODE_DEVELOPER;
    }

    /**
     * @inheritDoc
     */
    public function getTheme(): string
    {
        return (string) $this->design->getDesignTheme()->getFullPath();
    }

    /**
     * @inheritDoc
     */
    public function getStaticVersion(): string
    {
        return (string) $this->version->getValue();
    }
}
