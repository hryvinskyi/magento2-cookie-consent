<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Check\Stage;

use Hryvinskyi\CookieConsent\Api\Data\ConsentModel;
use Hryvinskyi\CookieConsent\Model\Check\CheckRun;
use Hryvinskyi\CookieConsent\Model\Check\OptionalNames;

/**
 * The agent removed what the server told it to and lists the names that survived
 *
 * What it is told to remove are the names of the latest inventory that need consent; the agent removes the test
 * consent cookie besides. A name the browser keeps (an `HttpOnly` cookie) survives, and the server knows that.
 */
class ClearedStage implements CheckStageInterface
{
    /**
     * @param OptionalNames $optionalNames
     */
    public function __construct(private readonly OptionalNames $optionalNames)
    {
    }

    /**
     * @inheritDoc
     */
    public function perPage(): bool
    {
        return false;
    }

    /**
     * @inheritDoc
     */
    public function appliesTo(ConsentModel $model, bool $signal): bool
    {
        return true;
    }

    /**
     * @inheritDoc
     */
    public function fields(): array
    {
        return ['survivors'];
    }

    /**
     * @inheritDoc
     */
    public function instruction(CheckRun $run, string $page): array
    {
        $inventories = $run->reportsOf('inventory');
        $latest = end($inventories);
        $names = $latest === false
            ? ['cookies' => [], 'local' => [], 'session' => []]
            : $this->optionalNames->ofReport($run->getStoreId(), $latest);

        return ['do' => 'clear', ...$names];
    }
}
