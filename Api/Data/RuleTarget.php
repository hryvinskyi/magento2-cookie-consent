<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Api\Data;

/**
 * What a blocking rule is matched against
 *
 * A closed set: the two address targets share one pattern grammar, the inline target has its own.
 *
 * @api
 */
enum RuleTarget: string
{
    /** The address of an external script */
    case ScriptSrc = 'script_src';

    /** The text of an inline script */
    case ScriptInline = 'script_inline';

    /** The address of an embedded frame */
    case EmbedSrc = 'embed_src';
}
