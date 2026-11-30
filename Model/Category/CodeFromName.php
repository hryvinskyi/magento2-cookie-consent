<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Category;

use Hryvinskyi\CookieConsent\Api\CategoryCodeGrammarInterface;

/**
 * Derives the code of a new category from the name a person typed
 *
 * The name is folded to lower-case ASCII: accents dropped (é → e), the letters that carry no accent spelled out
 * (ß → ss, æ → ae, ø → o, ł → l, þ → th), then every run of anything that is not a letter or a digit becomes one
 * underscore, and underscores at either end go. A code must start with a letter, so one that would start with a digit
 * is prefixed with `category_`; a name of nothing but symbols becomes `category`. The code is cut to the grammar's
 * length, never in the middle of a run of underscores at its end. A code already taken gets `_2`, `_3`… — the base
 * cut shorter so the suffix fits. What comes out is checked against the code grammar.
 *
 * Pure: it reads nothing but its arguments, so the same name and taken codes always give the same code.
 */
class CodeFromName
{
    /** The longest code the grammar takes: a letter and up to 31 more */
    public const MAX_LENGTH = 32;

    /** What a name of nothing but symbols becomes, and the prefix of one that starts with a digit */
    public const FALLBACK = 'category';

    /**
     * Letters that decomposition leaves as they are, spelled in ASCII
     */
    private const SPELLED = [
        'ß' => 'ss', 'ẞ' => 'ss', 'æ' => 'ae', 'Æ' => 'ae', 'œ' => 'oe', 'Œ' => 'oe', 'ø' => 'o', 'Ø' => 'o',
        'đ' => 'd', 'Đ' => 'd', 'ð' => 'd', 'Ð' => 'd', 'ł' => 'l', 'Ł' => 'l', 'þ' => 'th', 'Þ' => 'th',
        'ı' => 'i', 'ħ' => 'h', 'Ħ' => 'h', 'ŧ' => 't', 'Ŧ' => 't', 'ĸ' => 'k', 'ŀ' => 'l', 'Ŀ' => 'l',
    ];

    /**
     * @param CategoryCodeGrammarInterface $grammar
     */
    public function __construct(private readonly CategoryCodeGrammarInterface $grammar)
    {
    }

    /**
     * The code for a category of this name that none of the taken codes is
     *
     * @param string $name as typed
     * @param list<string> $taken the codes already in use
     * @return string
     * @throws \LogicException the derived code is outside the grammar, which the folding rules out
     */
    public function derive(string $name, array $taken): string
    {
        $base = $this->base($name);
        $inUse = array_fill_keys($taken, true);
        $code = $base;
        for ($suffix = 2; isset($inUse[$code]); $suffix++) {
            $tail = '_' . $suffix;
            $code = $this->cut($base, self::MAX_LENGTH - strlen($tail)) . $tail;
        }

        if (!$this->grammar->isValid($code)) {
            throw new \LogicException(sprintf('The code "%s" derived from a name is outside the grammar.', $code));
        }

        return $code;
    }

    /**
     * The name folded into a code, before it is made unique
     *
     * @param string $name
     * @return string
     */
    private function base(string $name): string
    {
        $folded = mb_check_encoding($name, 'UTF-8') ? $name : '';
        $folded = strtr($folded, self::SPELLED);
        $decomposed = \Normalizer::normalize($folded, \Normalizer::FORM_KD);
        $folded = is_string($decomposed) ? $decomposed : $folded;
        $folded = (string) preg_replace('/\p{M}+/u', '', $folded);
        $folded = strtr($folded, self::SPELLED);
        $folded = mb_strtolower($folded, 'UTF-8');
        $folded = trim((string) preg_replace('/[^a-z0-9]+/', '_', $folded), '_');

        if ($folded === '') {
            return self::FALLBACK;
        }
        if (ctype_digit($folded[0])) {
            $folded = self::FALLBACK . '_' . $folded;
        }

        return $this->cut($folded, self::MAX_LENGTH);
    }

    /**
     * The code cut to a length, without underscores left at its end
     *
     * @param string $code ASCII
     * @param int $length
     * @return string
     */
    private function cut(string $code, int $length): string
    {
        return rtrim(substr($code, 0, $length), '_');
    }
}
