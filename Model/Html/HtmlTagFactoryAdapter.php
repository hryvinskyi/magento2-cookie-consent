<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Html;

/**
 * Delegates to the generated factory of the start tag contract
 */
class HtmlTagFactoryAdapter implements HtmlTagFactoryInterface
{
    /**
     * @param HtmlTagInterfaceFactory $generated
     */
    public function __construct(private readonly HtmlTagInterfaceFactory $generated)
    {
    }

    /**
     * @inheritDoc
     */
    public function create(
        string $name,
        int $start,
        int $end,
        int $nameEnd,
        array $attributes,
        ?int $textStart = null,
        ?int $textEnd = null
    ): HtmlTagInterface {
        return $this->generated->create([
            'name' => $name,
            'start' => $start,
            'end' => $end,
            'nameEnd' => $nameEnd,
            'attributes' => $attributes,
            'textStart' => $textStart,
            'textEnd' => $textEnd,
        ]);
    }
}
