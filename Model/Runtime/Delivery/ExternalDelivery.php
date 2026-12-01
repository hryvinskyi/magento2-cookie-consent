<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Runtime\Delivery;

use Hryvinskyi\CookieConsent\Model\Runtime\ActivePartsInterface;
use Hryvinskyi\CookieConsent\Model\Runtime\RequiredPartsInterface;
use Hryvinskyi\CookieConsent\Model\Runtime\RuntimeAddressesInterface;
use Psr\Log\LoggerInterface;

/**
 * The runtime as the static runtime file: the element names the file's address and prints nothing of its own
 *
 * The file holds every declared part and the settings document names the active ones, so nothing is assembled,
 * read from the script cache or minified when a page is rendered. The store's runtime is available when every part
 * the composition root requires is active for the store — the rule the store's script applies, over the same answer
 * that fills the settings document's `active` list, so a page the browser's runtime would refuse to start is never
 * printed. Otherwise there is no element, and one critical line, the same as the store's script's, names the parts.
 */
class ExternalDelivery implements RuntimeDeliveryInterface
{
    /**
     * @param ActivePartsInterface $activeParts
     * @param RequiredPartsInterface $requiredParts
     * @param RuntimeAddressesInterface $addresses
     * @param LoggerInterface $logger
     */
    public function __construct(
        private readonly ActivePartsInterface $activeParts,
        private readonly RequiredPartsInterface $requiredParts,
        private readonly RuntimeAddressesInterface $addresses,
        private readonly LoggerInterface $logger
    ) {
    }

    /**
     * @inheritDoc
     */
    public function element(int $storeId): ?array
    {
        $missing = $this->requiredParts->missingFrom(array_keys($this->activeParts->forStore($storeId)));
        if ($missing !== []) {
            $this->logger->critical(
                'The consent runtime is unavailable: the required parts ' . implode(', ', $missing) .
                ' are not active.',
                ['store' => $storeId]
            );

            return null;
        }

        return ['attributes' => ['src' => $this->addresses->script()], 'content' => null];
    }
}
