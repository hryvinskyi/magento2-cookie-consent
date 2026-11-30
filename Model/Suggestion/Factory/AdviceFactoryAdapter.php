<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Suggestion\Factory;

use Hryvinskyi\CookieConsent\Api\AdviceFactoryInterface;
use Hryvinskyi\CookieConsent\Api\Data\AdviceInterface;
use Hryvinskyi\CookieConsent\Api\Data\AdviceInterfaceFactory;
use Hryvinskyi\CookieConsent\Api\Data\AdviceOutcome;
use Hryvinskyi\CookieConsent\Api\Data\SuggestionInterface;

/**
 * Delegates to the generated factory of the advice contract
 *
 * An answer without a suggestion leaves the suggestion's key out rather than passing null: the compiled container
 * would read the null as "not given" and inject an instance of the type.
 */
class AdviceFactoryAdapter implements AdviceFactoryInterface
{
    /**
     * @param AdviceInterfaceFactory $generated
     */
    public function __construct(private readonly AdviceInterfaceFactory $generated)
    {
    }

    /**
     * @inheritDoc
     */
    public function suggested(SuggestionInterface $suggestion): AdviceInterface
    {
        return $this->generated->create(['outcome' => AdviceOutcome::Suggested, 'suggestion' => $suggestion]);
    }

    /**
     * @inheritDoc
     */
    public function nothing(): AdviceInterface
    {
        return $this->generated->create(['outcome' => AdviceOutcome::Nothing]);
    }

    /**
     * @inheritDoc
     */
    public function unavailable(): AdviceInterface
    {
        return $this->generated->create(['outcome' => AdviceOutcome::Unavailable]);
    }
}
