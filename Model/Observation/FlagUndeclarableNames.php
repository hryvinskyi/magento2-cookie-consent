<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Observation;

use Magento\Framework\FlagManager;

/**
 * Keeps the count of undeclarable names in the platform's flag storage, under the module's own flag code
 *
 * An addition reads the flag and writes it once. Two additions at the same moment can lose one of them: the count
 * is a measure of how much was refused, not a ledger. A stored value that is not a whole number counts as zero.
 */
class FlagUndeclarableNames implements UndeclarableNamesInterface
{
    public const FLAG_CODE = 'hryvinskyi_cookie_consent_undeclarable_names';

    /**
     * @param FlagManager $flags
     */
    public function __construct(private readonly FlagManager $flags)
    {
    }

    /**
     * @inheritDoc
     */
    public function add(int $count): void
    {
        if ($count > 0) {
            $this->flags->saveFlag(self::FLAG_CODE, $this->total() + $count);
        }
    }

    /**
     * @inheritDoc
     */
    public function total(): int
    {
        $value = $this->flags->getFlagData(self::FLAG_CODE);

        return is_int($value) && $value > 0 ? $value : 0;
    }
}
