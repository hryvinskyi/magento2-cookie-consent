<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Api\Data;

/**
 * Who said that an observed name was seen
 *
 * An observation's evidence only ever rises, from browser to server: once the server saw the name itself, no later
 * report makes it a mere claim again.
 *
 * @api
 */
enum Evidence: string
{
    /** A visitor's browser reported the name; anyone can send such a report, so it is a claim */
    case Browser = 'browser';

    /** The server saw the name being written while it answered a request */
    case Server = 'server';
}
