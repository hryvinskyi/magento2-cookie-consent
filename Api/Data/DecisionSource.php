<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Api\Data;

/**
 * Where on the storefront a decision was made, as the storefront script reports it
 *
 * The browser's word, never checked: a value the server does not know, and a decision sent without one, is
 * recorded as unknown rather than refused.
 *
 * @api
 */
enum DecisionSource: string
{
    /** The consent banner */
    case Banner = 'banner';

    /** The cookie settings dialog */
    case Preferences = 'preferences';

    /** The page the declaration widget is placed on */
    case Declaration = 'declaration';

    /** The placeholder of an embed held back until its category is granted */
    case Embed = 'embed';

    /** A browser privacy signal, applied without a banner */
    case Signal = 'signal';

    /** The public script interface, called by the store's own code; also a source the script does not know */
    case Api = 'api';

    /** A decision recorded before the source was kept, or a source the server does not know */
    case Unknown = 'unknown';
}
