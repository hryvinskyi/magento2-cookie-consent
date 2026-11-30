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
 * Words every phrase as its English source, the way a store in the source language reads it
 */
class SourcePhraseTranslatorFake implements PhraseTranslatorInterface
{
    public function inStore(int $storeId, array $phrases): array
    {
        return array_combine($phrases, $phrases);
    }

    public function inCurrentLocale(array $phrases): array
    {
        return array_combine($phrases, $phrases);
    }
}
