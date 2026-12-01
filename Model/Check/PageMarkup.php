<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Check;

use Hryvinskyi\CookieConsent\Model\Runtime\File\RuntimeFileAddressInterface;
use Hryvinskyi\CookieConsent\ViewModel\Head\RuntimeRegistrar;

/**
 * Reads what a storefront check needs from a page's HTML: whether the consent runtime and its settings element are
 * on it, and how many scripts and embeds wait for consent
 *
 * Only start tags are read, and a script's text is dropped first, so markup written inside a script never counts.
 * The settings element is the script with the settings element's id. The runtime is a script whose address loads the
 * runtime file, or an inline script marked with the necessary category besides the settings element. A gated
 * script is a `text/plain` script with a consent category; a gated embed is any other element with a consent source
 * and a consent category and no `src`.
 *
 * @phpstan-type PageFacts array{runtime: bool, settings: bool, scripts: int, embeds: int}
 */
class PageMarkup
{
    private const SCRIPT_TEXT = '#(<script\b(?:[^>"\']|"[^"]*"|\'[^\']*\')*>).*?(</script\s*>)#is';
    private const TAG = '/<([a-zA-Z][a-zA-Z0-9-]*)\b((?:[^>"\']|"[^"]*"|\'[^\']*\')*)>/';
    private const ATTRIBUTE = '/([^\s=\/>"\']+)(?:\s*=\s*(?:"([^"]*)"|\'([^\']*)\'|([^\s"\'>]+)))?/';
    private const CATEGORY = 'data-consent-category';
    private const SOURCE = 'data-consent-src';

    /**
     * @param RuntimeFileAddressInterface $runtimeFile
     */
    public function __construct(private readonly RuntimeFileAddressInterface $runtimeFile)
    {
    }

    /**
     * What the page holds
     *
     * @param string $html
     * @return PageFacts
     */
    public function read(string $html): array
    {
        $facts = ['runtime' => false, 'settings' => false, 'scripts' => 0, 'embeds' => 0];
        $markup = preg_replace(self::SCRIPT_TEXT, '$1$2', $html) ?? $html;
        preg_match_all(self::TAG, $markup, $tags, PREG_SET_ORDER);
        foreach ($tags as $tag) {
            $name = strtolower($tag[1]);
            $attributes = $this->attributes($tag[2]);
            if ($name !== 'script') {
                $gated = isset($attributes[self::SOURCE], $attributes[self::CATEGORY]) && !isset($attributes['src']);
                $facts['embeds'] += $gated ? 1 : 0;
                continue;
            }
            $settings = ($attributes['id'] ?? '') === RuntimeRegistrar::SETTINGS_ELEMENT_ID;
            $facts['settings'] = $facts['settings'] || $settings;
            $facts['runtime'] = $facts['runtime'] || $this->isRuntime($attributes, $settings);
            $gated = strtolower($attributes['type'] ?? '') === 'text/plain' && isset($attributes[self::CATEGORY]);
            $facts['scripts'] += $gated ? 1 : 0;
        }

        return $facts;
    }

    /**
     * Whether a script element is the consent runtime
     *
     * @param array<string,string> $attributes
     * @param bool $settings whether it is the settings element
     * @return bool
     */
    private function isRuntime(array $attributes, bool $settings): bool
    {
        if (isset($attributes['src'])) {
            return $this->runtimeFile->isAddress($attributes['src']);
        }

        return !$settings
            && ($attributes[RuntimeRegistrar::OPT_OUT_ATTRIBUTE] ?? '') === RuntimeRegistrar::OPT_OUT_VALUE;
    }

    /**
     * A start tag's attributes, names in lower case, values as written; an attribute without a value reads as empty
     *
     * @param string $text
     * @return array<string, string>
     */
    private function attributes(string $text): array
    {
        preg_match_all(self::ATTRIBUTE, $text, $matches, PREG_SET_ORDER);
        $attributes = [];
        foreach ($matches as $match) {
            $attributes[strtolower($match[1])] ??= ($match[2] ?? '') . ($match[3] ?? '') . ($match[4] ?? '');
        }

        return $attributes;
    }
}
