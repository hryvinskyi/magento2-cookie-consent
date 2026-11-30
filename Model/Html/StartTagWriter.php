<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Html;

/**
 * Copies a start tag byte for byte, inserting attributes right after the element name and putting new bytes in place
 * of the ranges named
 *
 * The attributes go after the name because that place is the same in every tag: before the closing `>` the last
 * unquoted value would take a `/` that follows it.
 */
class StartTagWriter implements StartTagWriterInterface
{
    /**
     * @param AttributeTextInterface $text
     */
    public function __construct(private readonly AttributeTextInterface $text)
    {
    }

    /**
     * @inheritDoc
     */
    public function write(string $html, HtmlTagInterface $tag, array $added, array $replaced = []): string
    {
        $written = substr($html, $tag->getStart(), $tag->getNameEnd() - $tag->getStart());
        foreach ($added as $name => $value) {
            $written .= ' ' . $name . '="' . $this->text->escape($value) . '"';
        }

        $cursor = $tag->getNameEnd();
        foreach ($replaced as [$start, $end, $bytes]) {
            if ($start < $cursor || $end < $start || $end > $tag->getEnd()) {
                throw new \LogicException('The edits of a start tag overlap, run backwards or leave the tag.');
            }
            $written .= substr($html, $cursor, $start - $cursor) . $bytes;
            $cursor = $end;
        }

        return $written . substr($html, $cursor, $tag->getEnd() - $cursor);
    }
}
