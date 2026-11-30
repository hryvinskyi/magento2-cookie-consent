<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Suggestion;

/**
 * The providers the store already knows: what makes a suggestion's provider trustworthy enough to declare without a
 * person
 *
 * A provider is known when a catalogue entry carries its name or a tracker a person has reviewed carries it — never
 * when only an advisor produced it, so an advisor cannot vouch for itself. Nothing is kept between calls.
 */
interface KnownProvidersInterface
{
    /**
     * Every known provider name as it is written, each at most once, none empty
     *
     * @return list<string>
     */
    public function all(): array;
}
