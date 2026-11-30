<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Runtime\Delivery;

use Hryvinskyi\CookieConsent\Model\Runtime\RuntimeAddressesInterface;
use Hryvinskyi\CookieConsent\Model\Runtime\ScriptFingerprintInterface;

/**
 * The runtime as a synchronous external file with the same content: the element names the file's address, which
 * changes whenever the script does
 */
class ExternalDelivery implements RuntimeDeliveryInterface
{
    /**
     * @param RuntimeAddressesInterface $addresses
     * @param ScriptFingerprintInterface $fingerprint
     */
    public function __construct(
        private readonly RuntimeAddressesInterface $addresses,
        private readonly ScriptFingerprintInterface $fingerprint
    ) {
    }

    /**
     * @inheritDoc
     */
    public function element(int $storeId, string $script): array
    {
        return [
            'attributes' => ['src' => $this->addresses->script($storeId, $this->fingerprint->of($script))],
            'content' => null,
        ];
    }
}
