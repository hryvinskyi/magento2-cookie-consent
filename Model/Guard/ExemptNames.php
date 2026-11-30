<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Guard;

use Hryvinskyi\CookieConsent\Api\Data\StorageKind;
use Hryvinskyi\CookieConsent\Model\Catalog\OwnStorageNamesInterface;
use Magento\Framework\Session\Config\ConfigInterface as SessionConfigInterface;

/**
 * The session's own cookie and the consent cookies: refusing either would log every visitor out or forget the very
 * decision the guard judges by
 *
 * The consent cookies are the module's own cookies: the configured consent cookie, its test variant and the test
 * marker, all three in every request, whether it is a test request or not, and whatever test mode says. Both names
 * are settings, so they are asked on each call rather than assumed: the session cookie's of the platform's session
 * configuration, the consent cookie's of the module's own names, which read its setting.
 */
class ExemptNames implements ExemptNamesInterface
{
    /**
     * @param SessionConfigInterface $session
     * @param OwnStorageNamesInterface $own
     */
    public function __construct(
        private readonly SessionConfigInterface $session,
        private readonly OwnStorageNamesInterface $own
    ) {
    }

    /**
     * @inheritDoc
     */
    public function covers(string $name): bool
    {
        return $this->own->covers(StorageKind::Cookie, $name) || $name === $this->session->getName();
    }
}
