<?php
/**
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Unit\Model\Admin\Rules\Fake;

use Hryvinskyi\CookieConsent\Api\Data\RuleActivityInterface as RuleActivityData;
use Hryvinskyi\CookieConsent\Api\RuleActivityInterface;

/**
 * The activity it is given, by rule id; remembers the period it was asked about
 */
class ActivityFake implements RuleActivityInterface
{
    /**
     * @var int|null
     */
    public ?int $asked = null;

    /**
     * @param array<int, RuleActivityData> $activity
     */
    public function __construct(private readonly array $activity)
    {
    }

    public function forRules(int $days = 7): array
    {
        $this->asked = $days;

        return $this->activity;
    }
}
