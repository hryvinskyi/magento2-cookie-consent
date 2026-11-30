<?php
/**
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Unit\Model\Admin\Rules\Fake;

use Hryvinskyi\CookieConsent\Api\ContributedRulesInterface;
use Hryvinskyi\CookieConsent\Api\Data\ContributedRuleRowInterface;

/**
 * The contributed rows it is given
 */
class ContributedRulesFake implements ContributedRulesInterface
{
    /**
     * @param list<ContributedRuleRowInterface> $rows
     */
    public function __construct(private readonly array $rows)
    {
    }

    public function describeAll(): array
    {
        return $this->rows;
    }
}
