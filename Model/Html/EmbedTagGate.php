<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Html;

use Hryvinskyi\CookieConsent\Api\Data\RuleMatchInterface;
use Hryvinskyi\CookieConsent\Api\RuleSetInterface;

/**
 * Holds back an embedded frame whose address a blocking rule names
 *
 * The frame's `src` becomes `data-consent-src`, its value kept byte for byte, and `data-consent-category` is added.
 * A merchant's stored rule adds its id in `data-consent-rule`; a contributed rule has none. When the rule shows a
 * placeholder, the placeholder's title — or the rule's label when the title is empty — goes in `data-consent-label`
 * and the provider in `data-consent-provider`, each only when it is not empty; when it shows none,
 * `data-consent-placeholder="0"` says so and neither is added. Every `src` the tag carries is renamed: a browser
 * that met a second one after the first was renamed would load that one. Every other byte of the tag stays.
 */
class EmbedTagGate implements TagGateInterface
{
    public const CATEGORY_ATTRIBUTE = 'data-consent-category';
    public const SOURCE_ATTRIBUTE = 'data-consent-src';
    public const LABEL_ATTRIBUTE = 'data-consent-label';
    public const RULE_ATTRIBUTE = 'data-consent-rule';
    public const PROVIDER_ATTRIBUTE = 'data-consent-provider';
    public const PLACEHOLDER_ATTRIBUTE = 'data-consent-placeholder';

    /**
     * @param AttributeTextInterface $text
     * @param StartTagWriterInterface $writer
     */
    public function __construct(
        private readonly AttributeTextInterface $text,
        private readonly StartTagWriterInterface $writer
    ) {
    }

    /**
     * @inheritDoc
     */
    public function rewrite(string $html, HtmlTagInterface $tag, RuleSetInterface $rules): ?string
    {
        $src = $tag->attribute('src');
        if ($src === null) {
            return null;
        }
        $match = $rules->forEmbed($this->text->decode($src));
        if ($match === null) {
            return null;
        }

        $added = [self::CATEGORY_ATTRIBUTE => $match->getCategoryCode()] + $this->ruleAttribute($match)
            + $this->placeholderAttributes($match);
        $renamed = [];
        foreach ($tag->getAttributes() as $attribute) {
            if ($attribute['name'] === 'src') {
                $renamed[] = [$attribute['start'], $attribute['nameEnd'], self::SOURCE_ATTRIBUTE];
            }
        }

        return $this->writer->write($html, $tag, $added, $renamed);
    }

    /**
     * The id of the merchant's stored rule that won; nothing for a contributed rule
     *
     * @param RuleMatchInterface $match
     * @return array<string, string>
     */
    private function ruleAttribute(RuleMatchInterface $match): array
    {
        $ruleId = $match->getRuleId();

        return $ruleId === null ? [] : [self::RULE_ATTRIBUTE => (string) $ruleId];
    }

    /**
     * What the placeholder of the held-back frame shows, or that it shows none
     *
     * @param RuleMatchInterface $match
     * @return array<string, string>
     */
    private function placeholderAttributes(RuleMatchInterface $match): array
    {
        if (!$match->hasPlaceholder()) {
            return [self::PLACEHOLDER_ATTRIBUTE => '0'];
        }
        $title = $match->getPlaceholderTitle() !== '' ? $match->getPlaceholderTitle() : $match->getLabel();

        return array_filter(
            [self::LABEL_ATTRIBUTE => $title, self::PROVIDER_ATTRIBUTE => $match->getProvider()],
            static fn (string $value): bool => $value !== ''
        );
    }
}
