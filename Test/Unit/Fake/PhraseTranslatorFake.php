<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Unit\Fake;

use Hryvinskyi\CookieConsent\Model\Text\PhraseTranslatorInterface;

/**
 * Words a phrase as "<store>:<phrase>" (or "current:<phrase>") and records every call
 */
class PhraseTranslatorFake implements PhraseTranslatorInterface
{
    /**
     * @var list<array{0: int|null, 1: list<string>}>
     */
    public array $calls = [];

    public function inStore(int $storeId, array $phrases): array
    {
        $this->calls[] = [$storeId, $phrases];
        $wording = [];
        foreach ($phrases as $phrase) {
            $wording[$phrase] = $storeId . ':' . $phrase;
        }

        return $wording;
    }

    public function inCurrentLocale(array $phrases): array
    {
        $this->calls[] = [null, $phrases];
        $wording = [];
        foreach ($phrases as $phrase) {
            $wording[$phrase] = 'current:' . $phrase;
        }

        return $wording;
    }
}
