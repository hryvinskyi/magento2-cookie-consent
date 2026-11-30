<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Check;

/**
 * Collects the pages of the `pages` pool, in pool order, as paths on the store's origin
 *
 * Each contributed path is joined to the path of the store's secure base address; a path that does not start with `/`
 * or is not a page path is dropped, a repeated one kept once, and the list ends at the run's page limit. An item
 * that is not a page source is a configuration fault and fails loudly.
 */
class CheckPages
{
    /**
     * @param StorefrontInterface $storefront
     * @param ReportReader $reader
     * @param AddressParts $addresses
     * @param array<string,object> $pages the page sources by name
     */
    public function __construct(
        private readonly StorefrontInterface $storefront,
        private readonly ReportReader $reader,
        private readonly AddressParts $addresses,
        private readonly array $pages = []
    ) {
    }

    /**
     * The paths a run on the store visits, at most three
     *
     * @param int $storeId
     * @return list<string>
     * @throws CheckRefusedException the store view does not exist
     */
    public function forStore(int $storeId): array
    {
        $basePath = rtrim($this->addresses->path($this->storefront->secureBase($storeId)), '/');
        $paths = [];
        foreach ($this->pages as $name => $source) {
            if (!$source instanceof CheckPagesInterface) {
                throw new \LogicException('The storefront check page source "' . $name . '" is no page source.');
            }
            foreach ($source->paths($storeId) as $path) {
                $joined = str_starts_with($path, '/') ? $this->reader->path($basePath . $path) : '';
                if ($joined !== '' && count($paths) < CheckRun::PAGE_LIMIT) {
                    $paths[$joined] = $joined;
                }
            }
        }

        return array_values($paths);
    }
}
