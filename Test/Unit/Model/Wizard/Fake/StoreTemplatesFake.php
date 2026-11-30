<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Unit\Model\Wizard\Fake;

use Hryvinskyi\CookieConsent\Model\Banner\BannerTemplatesInterface;

/**
 * The templates' markup of each store view it is given, failing for the ones whose language cannot be entered, and
 * noting the store views asked
 */
class StoreTemplatesFake implements BannerTemplatesInterface
{
    /**
     * @var list<int>
     */
    public array $asked = [];

    /**
     * @param array<int, string> $markup each store view's markup
     * @param list<int> $broken store views whose language cannot be entered
     */
    public function __construct(private readonly array $markup, private readonly array $broken = [])
    {
    }

    public function markup(int $storeId): string
    {
        $this->asked[] = $storeId;
        if (in_array($storeId, $this->broken, true)) {
            throw new \RuntimeException('The language of store ' . $storeId . ' could not be entered.');
        }

        return $this->markup[$storeId] ?? '';
    }
}
