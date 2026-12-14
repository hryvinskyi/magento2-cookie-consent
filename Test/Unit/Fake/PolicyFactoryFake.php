<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Unit\Fake;

use Hryvinskyi\CookieConsent\Api\Data\ConsentModel;
use Hryvinskyi\CookieConsent\Api\Data\PolicyInterface;
use Hryvinskyi\CookieConsent\Api\PolicyFactoryInterface;
use Hryvinskyi\CookieConsent\Model\Consent\CategoryCodeGrammar;
use Hryvinskyi\CookieConsent\Model\Consent\Policy;

/**
 * Builds the real policy, as the container's factory would
 */
class PolicyFactoryFake implements PolicyFactoryInterface
{
    public function create(
        ConsentModel $model,
        int $revision,
        int $lifetime,
        array $categories,
        string $hash = '',
        array $grantedBeforeDecision = []
    ): PolicyInterface {
        return new Policy(new CategoryCodeGrammar(), $model, $revision, $lifetime, $categories, $hash, $grantedBeforeDecision);
    }
}
