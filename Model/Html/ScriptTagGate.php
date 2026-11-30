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
 * Holds back a script a blocking rule names: by its address when it has a `src`, by its text when it has none
 *
 * Only a script a browser would run is asked about: a classic one (no type, an empty one, or a JavaScript MIME
 * type) or a module. A data block — JSON, a template, any other type, `text/plain` included — is left alone.
 * The held-back script gets `type="text/plain"` in place of its own type attribute (or as a new one) and
 * `data-consent-category`, and when a merchant's stored rule won, that rule's id in `data-consent-rule` (a
 * contributed rule has none); a module's type moves to `data-consent-type`, a classic script's type is dropped,
 * because that is what the storefront restores. Every other byte of the tag, the `nonce` included, and the text
 * stay as they were.
 */
class ScriptTagGate implements TagGateInterface
{
    public const HELD_BACK_TYPE = 'text/plain';
    public const CATEGORY_ATTRIBUTE = 'data-consent-category';
    public const TYPE_ATTRIBUTE = 'data-consent-type';
    public const RULE_ATTRIBUTE = 'data-consent-rule';

    private const WHITESPACE = " \t\n\f\r";
    private const MODULE = 'module';

    /** The type strings a browser runs as a classic script once lower-cased and trimmed, the empty one included */
    private const CLASSIC = [
        '' => true,
        'application/ecmascript' => true,
        'application/javascript' => true,
        'application/x-ecmascript' => true,
        'application/x-javascript' => true,
        'text/ecmascript' => true,
        'text/javascript' => true,
        'text/javascript1.0' => true,
        'text/javascript1.1' => true,
        'text/javascript1.2' => true,
        'text/javascript1.3' => true,
        'text/javascript1.4' => true,
        'text/javascript1.5' => true,
        'text/jscript' => true,
        'text/livescript' => true,
        'text/x-ecmascript' => true,
        'text/x-javascript' => true,
    ];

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
        $type = $this->typeString($tag);
        $essence = strtolower(trim($type, self::WHITESPACE));
        $classic = isset(self::CLASSIC[$essence]);
        if (!$classic && $essence !== self::MODULE) {
            return null;
        }
        $match = $this->match($html, $tag, $rules);
        if ($match === null) {
            return null;
        }

        $added = [self::CATEGORY_ATTRIBUTE => $match->getCategoryCode()];
        $ruleId = $match->getRuleId();
        if ($ruleId !== null) {
            $added[self::RULE_ATTRIBUTE] = (string) $ruleId;
        }
        if (!$classic) {
            $added[self::TYPE_ATTRIBUTE] = $type;
        }
        $own = $this->typeAttribute($tag);
        if ($own === null) {
            return $this->writer->write($html, $tag, ['type' => self::HELD_BACK_TYPE] + $added);
        }

        return $this->writer->write($html, $tag, $added, [
            [$own['start'], $own['end'], 'type="' . self::HELD_BACK_TYPE . '"'],
        ]);
    }

    /**
     * The script's type string as a browser reads it
     *
     * That is its type attribute, or with none, `text/` and a language attribute that is not empty.
     *
     * @param HtmlTagInterface $tag
     * @return string
     */
    private function typeString(HtmlTagInterface $tag): string
    {
        $type = $tag->attribute('type');
        if ($type !== null) {
            return $this->text->decode($type);
        }
        $language = $this->text->decode($tag->attribute('language') ?? '');

        return $language === '' ? '' : 'text/' . $language;
    }

    /**
     * What the rule set says about the script: by address when it has a `src`, by its text otherwise
     *
     * @param string $html
     * @param HtmlTagInterface $tag
     * @param RuleSetInterface $rules
     * @return RuleMatchInterface|null
     */
    private function match(string $html, HtmlTagInterface $tag, RuleSetInterface $rules): ?RuleMatchInterface
    {
        $src = $tag->attribute('src');
        if ($src !== null) {
            return $rules->forScript($this->text->decode($src));
        }
        $start = $tag->getTextStart() ?? $tag->getEnd();

        return $rules->forInlineScript(substr($html, $start, ($tag->getTextEnd() ?? $start) - $start));
    }

    /**
     * The script's first type attribute, the one a browser reads
     *
     * @param HtmlTagInterface $tag
     * @return array{start: int, end: int}|null
     */
    private function typeAttribute(HtmlTagInterface $tag): ?array
    {
        foreach ($tag->getAttributes() as $attribute) {
            if ($attribute['name'] === 'type') {
                return ['start' => $attribute['start'], 'end' => $attribute['end']];
            }
        }

        return null;
    }
}
