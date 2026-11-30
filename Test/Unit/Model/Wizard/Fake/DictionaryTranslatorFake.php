<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Unit\Model\Wizard\Fake;

use Hryvinskyi\CookieConsent\Model\Text\PhraseTranslatorInterface;
use Hryvinskyi\CookieConsent\Model\Text\StoreEnvironmentException;

/**
 * Words phrases from a dictionary per store, a phrase it does not list as written; a store listed as failing cannot be
 * entered. Keeps every store it was asked for.
 */
class DictionaryTranslatorFake implements PhraseTranslatorInterface
{
    /**
     * @var list<array{0: int, 1: list<string>}>
     */
    public array $calls = [];

    /**
     * @param array<int, array<string, string>> $dictionaries keyed by store id
     * @param list<int> $failing
     */
    public function __construct(private readonly array $dictionaries = [], private readonly array $failing = [])
    {
    }

    public function inStore(int $storeId, array $phrases): array
    {
        $this->calls[] = [$storeId, $phrases];
        if (in_array($storeId, $this->failing, true)) {
            throw new StoreEnvironmentException('Store ' . $storeId . ' cannot be entered.');
        }
        $wording = [];
        foreach ($phrases as $phrase) {
            $wording[$phrase] = $this->dictionaries[$storeId][$phrase] ?? $phrase;
        }

        return $wording;
    }

    public function inCurrentLocale(array $phrases): array
    {
        throw new \LogicException('The wizard words categories for stores only.');
    }
}
