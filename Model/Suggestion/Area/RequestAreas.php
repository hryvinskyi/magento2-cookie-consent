<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Suggestion\Area;

/**
 * The areas a visitor or an API client reaches, where no advisor is asked and no suggestion is acted on
 *
 * A tracker saved there would hand an anonymous client a purge of every cached page and a snapshot write.
 */
class RequestAreas
{
    /**
     * The areas' codes in the platform
     */
    private const CODES = [
        'frontend' => true,
        'webapi_rest' => true,
        'webapi_soap' => true,
        'graphql' => true,
    ];

    /**
     * Whether the area with this code is reached by a visitor or an API client
     *
     * @param string $area
     * @return bool
     */
    public function isRequest(string $area): bool
    {
        return isset(self::CODES[$area]);
    }
}
