<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Html;

use Hryvinskyi\CookieConsent\Api\RuleSetInterface;

/**
 * Rewrites the matching start tags of a document by copying the bytes between them, never by parsing and writing
 * the document again
 *
 * The scanner finds the tags; the gate of the tag's element, from the `gates` argument (element name → gate),
 * decides and writes its held-back form. A tag that already carries `data-consent-category` — markup held back
 * already, or opted out with `data-consent-category="necessary"` — is never handed to a gate. A tag of an element
 * no gate is declared for fails loudly: the scanner and the gates disagree, and nothing would hold it back.
 */
class HtmlGate implements HtmlGateInterface
{
    /** The attribute that marks a tag the gate leaves alone */
    public const MARKER_ATTRIBUTE = 'data-consent-category';

    /**
     * @var array<string, TagGateInterface>
     */
    private readonly array $gates;

    /**
     * @param HtmlTagScannerInterface $scanner
     * @param array<array-key,mixed> $gates element name to gate
     * @throws \LogicException an item is not a tag gate
     */
    public function __construct(
        private readonly HtmlTagScannerInterface $scanner,
        array $gates = []
    ) {
        $checked = [];
        foreach ($gates as $name => $gate) {
            if (!$gate instanceof TagGateInterface) {
                throw new \LogicException(
                    'The HTML gate of "' . $name . '" is not a ' . TagGateInterface::class . '.'
                );
            }
            $checked[(string) $name] = $gate;
        }
        $this->gates = $checked;
    }

    /**
     * @inheritDoc
     */
    public function gate(string $html, RuleSetInterface $rules): string
    {
        $gated = '';
        $cursor = 0;
        foreach ($this->scanner->scan($html) as $tag) {
            if ($tag->has(self::MARKER_ATTRIBUTE)) {
                continue;
            }
            $written = $this->gateOf($tag)->rewrite($html, $tag, $rules);
            if ($written === null) {
                continue;
            }
            $gated .= substr($html, $cursor, $tag->getStart() - $cursor) . $written;
            $cursor = $tag->getEnd();
        }

        return $cursor === 0 ? $html : $gated . substr($html, $cursor);
    }

    /**
     * The gate declared for the tag's element
     *
     * @param HtmlTagInterface $tag
     * @return TagGateInterface
     * @throws \LogicException no gate is declared for the element
     */
    private function gateOf(HtmlTagInterface $tag): TagGateInterface
    {
        $gate = $this->gates[$tag->getName()] ?? null;
        if ($gate === null) {
            throw new \LogicException('No HTML gate is declared for the element "' . $tag->getName() . '".');
        }

        return $gate;
    }
}
