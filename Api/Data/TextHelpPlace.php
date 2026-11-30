<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Api\Data;

/**
 * The admin screen that asks for text help
 *
 * The words differ per screen: the note under a suggestion, whether a discard link is shown, the line shown while
 * nothing can help. The set is closed: a screen the core does not have cannot ask.
 *
 * @api
 */
enum TextHelpPlace: string
{
    /** The drawer of a name the browsers reported and nobody declared yet */
    case Observed = 'observed';

    /** The drawer of a declared tracker */
    case Declaration = 'declaration';

    /** The texts step of the setup, where the banner's and the categories' texts are translated */
    case SetupTexts = 'setup_texts';
}
