<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Milestone;

use Magento\Framework\FlagManager;

/**
 * Keeps each moment as one of the platform's flags, under the module's prefix and the code
 *
 * The flag holds the unix seconds as a number. A flag whose data is not a non-negative whole number — written by
 * hand, or by something else under the same name — reads as no moment rather than as a wrong one.
 */
class FlagMilestones implements MilestonesInterface
{
    /** What every flag name starts with, so the module's moments never meet another module's flags */
    public const PREFIX = 'hryvinskyi_cookie_consent_milestone_';

    private const CODE = '/\A[a-z][a-z0-9_]{0,63}\z/';

    /**
     * @param FlagManager $flags
     */
    public function __construct(private readonly FlagManager $flags)
    {
    }

    /**
     * @inheritDoc
     */
    public function record(string $code, int $at): void
    {
        if ($at < 0) {
            throw new \InvalidArgumentException('A milestone cannot lie before 1970.');
        }
        $this->flags->saveFlag($this->flagCode($code), $at);
    }

    /**
     * @inheritDoc
     */
    public function clear(string $code): void
    {
        $this->flags->deleteFlag($this->flagCode($code));
    }

    /**
     * @inheritDoc
     */
    public function get(string $code): ?int
    {
        $value = $this->flags->getFlagData($this->flagCode($code));
        if (is_string($value) && ctype_digit($value) && strlen($value) <= 18) {
            return (int) $value;
        }

        return is_int($value) && $value >= 0 ? $value : null;
    }

    /**
     * The flag's name for a code
     *
     * @param string $code
     * @return string
     * @throws \InvalidArgumentException
     */
    private function flagCode(string $code): string
    {
        if (preg_match(self::CODE, $code) !== 1) {
            throw new \InvalidArgumentException(
                'A milestone code is a lower-case letter, then up to 63 of a-z, 0-9 and _.'
            );
        }

        return self::PREFIX . $code;
    }
}
