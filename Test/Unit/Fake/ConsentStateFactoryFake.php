<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Unit\Fake;

use Hryvinskyi\CookieConsent\Api\ConsentStateFactoryInterface;
use Hryvinskyi\CookieConsent\Api\Data\ConsentStateInterface;
use Hryvinskyi\CookieConsent\Api\Data\DecisionMethod;
use Hryvinskyi\CookieConsent\Model\Consent\CategoryCodeGrammar;
use Hryvinskyi\CookieConsent\Model\Consent\ConsentIdGrammar;
use Hryvinskyi\CookieConsent\Model\Consent\ConsentState;

/**
 * Builds the real consent state, as the container's factory would
 */
class ConsentStateFactoryFake implements ConsentStateFactoryInterface
{
    public function undecided(): ConsentStateInterface
    {
        return new ConsentState(new CategoryCodeGrammar(), new ConsentIdGrammar());
    }

    public function decided(
        string $id,
        int $revision,
        int $decidedAt,
        DecisionMethod $method,
        array $grantedCodes
    ): ConsentStateInterface {
        return new ConsentState(
            new CategoryCodeGrammar(),
            new ConsentIdGrammar(),
            $id,
            $revision,
            $decidedAt,
            $grantedCodes,
            $method
        );
    }
}
