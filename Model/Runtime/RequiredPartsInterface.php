<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Runtime;

/**
 * The parts the composition root cannot start without
 *
 * It answers about a set of codes it is handed and decides nothing about which parts a store starts: a store's
 * caller hands it the codes of the store's active parts, the runtime file's builder the codes of the whole pool.
 */
interface RequiredPartsInterface
{
    /**
     * The required codes a set of part codes lacks, in the order they are required
     *
     * @param list<string> $codes
     * @return list<string>
     */
    public function missingFrom(array $codes): array;
}
