<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Unit\Model\Document\Fake;

use Hryvinskyi\CookieConsent\Model\Document\LabelTranslatorInterface;

/**
 * Labels from a dictionary the test gives, a phrase it does not hold as written; notes every phrase asked for
 */
class LabelsFake implements LabelTranslatorInterface
{
    /**
     * @var list<string>
     */
    public array $asked = [];

    /**
     * @param array<string, string> $dictionary
     */
    public function __construct(private readonly array $dictionary = [])
    {
    }

    public function translate(string $phrase, array $arguments = []): string
    {
        $this->asked[] = $phrase;
        $pairs = [];
        foreach ($arguments as $index => $argument) {
            $pairs['%' . ($index + 1)] = $argument;
        }

        return strtr($this->dictionary[$phrase] ?? $phrase, $pairs);
    }
}
