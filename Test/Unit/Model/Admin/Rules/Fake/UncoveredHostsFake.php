<?php
/**
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Unit\Model\Admin\Rules\Fake;

use Hryvinskyi\CookieConsent\Api\Data\UncoveredHostInterface;
use Hryvinskyi\CookieConsent\Api\UncoveredHostsInterface;

/**
 * The hosts it is given; remembers the period it was asked about
 */
class UncoveredHostsFake implements UncoveredHostsInterface
{
    /**
     * @var int|null
     */
    public ?int $asked = null;

    /**
     * @param list<UncoveredHostInterface> $hosts
     */
    public function __construct(private readonly array $hosts)
    {
    }

    public function list(int $days = 7): array
    {
        $this->asked = $days;

        return $this->hosts;
    }
}
