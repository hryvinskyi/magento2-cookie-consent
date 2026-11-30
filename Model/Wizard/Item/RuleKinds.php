<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Wizard\Item;

use Hryvinskyi\CookieConsent\Api\Data\RuleTarget;

/**
 * The kind a blocking rule shows in the setup wizard for what it is matched against, and back
 *
 * `script` for an external script's address, `embed` for an embedded frame's address, `inline` for the text of an
 * inline script.
 */
class RuleKinds
{
    /**
     * Each rule target's value to its kind
     */
    private const KINDS = [
        'script_src' => 'script',
        'embed_src' => 'embed',
        'script_inline' => 'inline',
    ];

    /**
     * The kind of a rule target
     *
     * @param RuleTarget $target
     * @return string
     */
    public function kindOf(RuleTarget $target): string
    {
        return self::KINDS[$target->value];
    }

    /**
     * The rule target of a kind; null for a kind there is none of
     *
     * @param string $kind
     * @return RuleTarget|null
     */
    public function targetOf(string $kind): ?RuleTarget
    {
        $target = array_search($kind, self::KINDS, true);

        return $target === false ? null : RuleTarget::tryFrom($target);
    }
}
