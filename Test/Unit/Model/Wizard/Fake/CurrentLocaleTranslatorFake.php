<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Unit\Model\Wizard\Fake;

use Hryvinskyi\CookieConsent\Model\Text\PhraseTranslatorInterface;

/**
 * The admin user's wording: each phrase as the dictionary words it, otherwise as it is
 */
class CurrentLocaleTranslatorFake implements PhraseTranslatorInterface
{
    /**
     * @var list<list<string>>
     */
    public array $calls = [];

    /**
     * @param array<string, string> $dictionary
     */
    public function __construct(private readonly array $dictionary = [])
    {
    }

    public function inStore(int $storeId, array $phrases): array
    {
        throw new \LogicException('The wizard words these phrases for the admin user only.');
    }

    public function inCurrentLocale(array $phrases): array
    {
        $this->calls[] = $phrases;
        $wording = [];
        foreach ($phrases as $phrase) {
            $wording[$phrase] = $this->dictionary[$phrase] ?? $phrase;
        }

        return $wording;
    }
}
