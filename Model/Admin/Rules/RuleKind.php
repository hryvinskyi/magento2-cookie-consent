<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Admin\Rules;

use Hryvinskyi\CookieConsent\Api\Data\RuleTarget;

/**
 * What a blocking rule is, as the Blocking rules page names it: a script, an embed, or an inline script
 *
 * The page offers the first two when a rule is added; an inline script rule is only ever listed and edited. Each kind
 * is one target of the rule contract.
 */
enum RuleKind: string
{
    /** A script loaded from an address */
    case Script = 'script';

    /** An embedded frame loaded from an address */
    case Embed = 'embed';

    /** A script written into the page, recognised by a fragment of its text */
    case Inline = 'inline';

    /**
     * The target a rule of this kind has
     *
     * @return RuleTarget
     */
    public function target(): RuleTarget
    {
        return match ($this) {
            self::Script => RuleTarget::ScriptSrc,
            self::Embed => RuleTarget::EmbedSrc,
            self::Inline => RuleTarget::ScriptInline,
        };
    }

    /**
     * Whether a rule of this kind can be added from the page
     *
     * @return bool
     */
    public function isOffered(): bool
    {
        return $this !== self::Inline;
    }
}
