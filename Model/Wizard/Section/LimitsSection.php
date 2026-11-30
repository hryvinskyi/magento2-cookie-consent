<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Wizard\Section;

use Hryvinskyi\CookieConsent\Api\CategoryCodeGrammarInterface;
use Hryvinskyi\CookieConsent\Api\Data\TextHelpTextKind;
use Hryvinskyi\CookieConsent\Model\Category\CategoryRules;
use Hryvinskyi\CookieConsent\Model\Wizard\DataSectionInterface;

/**
 * The limits the server checks a text against when it is saved, so the steps can warn before a save is refused
 *
 * `category` holds the longest category name and description and the pattern of a category code, as the category
 * rules check them. `texts` holds, per setting key of a banner text, the kind of text it is and the most characters
 * its save takes: the kinds are the ones the core's text rules know, and each kind's length is the one the setting's
 * own save checks. Which setting is which kind is the `textKinds` argument in di.xml; a kind the core does not know
 * fails the section.
 */
class LimitsSection implements DataSectionInterface
{
    public const KEY = 'limits';

    /**
     * @param array<array-key,mixed> $textKinds the kind of each banner text, keyed by its setting key
     */
    public function __construct(private readonly array $textKinds = [])
    {
    }

    /**
     * @inheritDoc
     */
    public function getKey(): string
    {
        return self::KEY;
    }

    /**
     * @inheritDoc
     *
     * @return array{
     *     category: array{name: int, description: int, code: string},
     *     texts: array<string, array{kind: string, maxLength: int}>|\stdClass
     * }
     * @throws \InvalidArgumentException a text's kind is not one the core knows
     */
    public function getData(): array
    {
        $texts = [];
        foreach ($this->textKinds as $key => $value) {
            $kind = is_string($value) ? TextHelpTextKind::tryFrom($value) : null;
            if ($kind === null) {
                throw new \InvalidArgumentException(sprintf('The banner text "%s" names no known kind.', $key));
            }
            $texts[(string) $key] = ['kind' => $kind->value, 'maxLength' => $kind->maxLength()];
        }

        return [
            'category' => [
                'name' => CategoryRules::MAX_NAME_LENGTH,
                'description' => CategoryRules::MAX_DESCRIPTION_LENGTH,
                'code' => CategoryCodeGrammarInterface::PATTERN,
            ],
            'texts' => $texts === [] ? (object) [] : $texts,
        ];
    }
}
