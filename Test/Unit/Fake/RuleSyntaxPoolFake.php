<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Unit\Fake;

use Hryvinskyi\CookieConsent\Model\Rule\Syntax\AddressRuleSyntax;
use Hryvinskyi\CookieConsent\Model\Rule\Syntax\InlineRuleSyntax;
use Hryvinskyi\CookieConsent\Model\Rule\Syntax\RuleSyntaxPool;

/**
 * The real syntax pool with the map the container is configured with
 */
class RuleSyntaxPoolFake extends RuleSyntaxPool
{
    public function __construct()
    {
        $address = new AddressRuleSyntax();
        parent::__construct([
            'script_src' => $address,
            'embed_src' => $address,
            'script_inline' => new InlineRuleSyntax(),
        ]);
    }
}
