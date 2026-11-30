<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Runtime;

/**
 * What the runtime's files depend on besides the store: the deployment mode, the design, the static-content version
 */
interface ViewContextInterface
{
    /**
     * Whether the application runs in developer mode, where a part file can change with no version changing
     *
     * @return bool
     */
    public function isDeveloperMode(): bool;

    /**
     * The design theme the files are read from
     *
     * @return string
     */
    public function getTheme(): string;

    /**
     * The static-content version, which changes with every deployment of static files
     *
     * @return string
     */
    public function getStaticVersion(): string;
}
