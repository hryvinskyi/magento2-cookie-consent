<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Unit\ViewModel\Admin\Fake;

use Hryvinskyi\CookieConsent\Model\Banner\BannerTemplatesInterface;

/**
 * Answers fixed markup and notes the store views it was asked for
 */
class BannerTemplatesFake implements BannerTemplatesInterface
{
    /**
     * @var list<int>
     */
    public array $asked = [];

    public function __construct(public string $markup = '<template id="hryvinskyi-cookie-consent-banner"></template>')
    {
    }

    public function markup(int $storeId): string
    {
        $this->asked[] = $storeId;

        return $this->markup;
    }
}
