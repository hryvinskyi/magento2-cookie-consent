<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\TextHelp;

use Hryvinskyi\CookieConsent\Api\CategoryRepositoryInterface;
use Hryvinskyi\CookieConsent\Api\Data\TextHelpOutcome;
use Hryvinskyi\CookieConsent\Api\Data\TextHelpResultInterface;
use Hryvinskyi\CookieConsent\Api\Data\TextHelpTextKind;
use Hryvinskyi\CookieConsent\Api\TextHelpResultFactoryInterface;
use Hryvinskyi\CookieConsent\Model\Tracker\TrackerRules;

/**
 * Cleans what text help answered, so a person sees plain text that the core's own rules accept when it is saved
 *
 * Every text, in this order: a text that is not UTF-8 becomes empty; a line break becomes a line feed where the
 * text may hold one and a space where it may not, and a tab becomes a space; any other control character (Unicode's
 * category Cc) is removed; a markup tag (`<` then a letter, `/`, `!` or `?`, up to the next `>`) is removed, then
 * any `<` or `>` left; runs of spaces become one space and spaces around a line feed go; the text is trimmed, cut
 * to its limit in characters and trimmed again.
 *
 * The limits: a purpose and a retention their kind's (TextHelpTextKind::Purpose, TextHelpTextKind::Retention), a
 * provider the tracker rules', a translation its kind's, a worded reason 255 characters on one line. A provider link
 * is kept only as an absolute https address no longer than the tracker rules allow, without white space, quotes or
 * angle brackets — a link is dropped, never cut. A category code is kept only when it names an active category that
 * is not the essential one: only a person puts a tracker there, the same rule automatic declaration follows.
 *
 * An answer whose purpose or translated text is empty once cleaned becomes TextHelpOutcome::Unusable; a translation
 * keeps its text alone. An unanswered result keeps its outcome and its cleaned reason, and nothing else.
 */
class AnswerSanitiser implements AnswerSanitiserInterface
{
    public const MAX_REASON_LENGTH = 255;

    private const HTTPS_PREFIX = 'https://';

    /**
     * Any line break: CR LF, LF, CR, vertical tab, form feed, next line, line and paragraph separators
     */
    private const LINE_BREAK = '/\R/u';

    /**
     * A control character other than the line feed
     */
    private const CONTROL = '/[^\P{Cc}\n]/u';

    /**
     * A markup tag: an angle bracket opening an element, a closing tag, a comment or a declaration, up to its end
     */
    private const TAG = '/<[A-Za-z\/!?][^<>]*>/u';

    private const ANGLE_BRACKET = '/[<>]/u';

    private const SPACES = '/ {2,}/u';

    private const SPACES_AROUND_LINE_FEED = '/ *\n */u';

    private const NOT_IN_URL = '/[\s<>"]/u';

    /**
     * @param TextHelpResultFactoryInterface $results
     * @param CategoryRepositoryInterface $categories
     */
    public function __construct(
        private readonly TextHelpResultFactoryInterface $results,
        private readonly CategoryRepositoryInterface $categories
    ) {
    }

    /**
     * @inheritDoc
     */
    public function suggestion(TextHelpResultInterface $answer): TextHelpResultInterface
    {
        if (!$answer->getOutcome()->isAnswered()) {
            return $this->unanswered($answer);
        }
        $purpose = $this->clean(
            $answer->getText(),
            TextHelpTextKind::Purpose->maxLength(),
            TextHelpTextKind::Purpose->allowsLineBreaks()
        );
        if ($purpose === '') {
            return $this->results->unanswered(TextHelpOutcome::Unusable);
        }

        return $this->results->suggested(
            $purpose,
            $this->offeredCategory($answer->getCategoryCode()),
            $this->clean($answer->getProvider(), TrackerRules::MAX_PROVIDER_LENGTH, false),
            $this->httpsAddress($answer->getProviderUrl()),
            $this->clean(
                $answer->getRetention(),
                TextHelpTextKind::Retention->maxLength(),
                TextHelpTextKind::Retention->allowsLineBreaks()
            )
        );
    }

    /**
     * @inheritDoc
     */
    public function translation(TextHelpResultInterface $answer, TextHelpTextKind $kind): TextHelpResultInterface
    {
        if (!$answer->getOutcome()->isAnswered()) {
            return $this->unanswered($answer);
        }
        $text = $this->clean($answer->getText(), $kind->maxLength(), $kind->allowsLineBreaks());

        return $text === ''
            ? $this->results->unanswered(TextHelpOutcome::Unusable)
            : $this->results->translated($text);
    }

    /**
     * The unanswered result with its outcome and its reason, cleaned
     *
     * @param TextHelpResultInterface $answer
     * @return TextHelpResultInterface
     */
    private function unanswered(TextHelpResultInterface $answer): TextHelpResultInterface
    {
        return $this->results->unanswered(
            $answer->getOutcome(),
            $this->clean($answer->getReason(), self::MAX_REASON_LENGTH, false)
        );
    }

    /**
     * The text as plain text within its limit
     *
     * @param string $text
     * @param int $maxLength in characters
     * @param bool $lineBreaks whether the text may hold line feeds
     * @return string
     */
    private function clean(string $text, int $maxLength, bool $lineBreaks): string
    {
        if (!mb_check_encoding($text, 'UTF-8')) {
            return '';
        }
        $text = $this->replace(self::LINE_BREAK, $lineBreaks ? "\n" : ' ', $text);
        $text = str_replace("\t", ' ', $text);
        $text = $this->replace(self::CONTROL, '', $text);
        $text = $this->replace(self::TAG, '', $text);
        $text = $this->replace(self::ANGLE_BRACKET, '', $text);
        $text = $this->replace(self::SPACES, ' ', $text);
        $text = trim($this->replace(self::SPACES_AROUND_LINE_FEED, "\n", $text));

        return mb_strlen($text, 'UTF-8') > $maxLength ? rtrim(mb_substr($text, 0, $maxLength, 'UTF-8')) : $text;
    }

    /**
     * The text with every match of the pattern replaced; empty if the pattern cannot run on it
     *
     * @param string $pattern
     * @param string $replacement
     * @param string $text
     * @return string
     */
    private function replace(string $pattern, string $replacement, string $text): string
    {
        return preg_replace($pattern, $replacement, $text) ?? '';
    }

    /**
     * The link when it is an absolute https address with a host that fits the tracker rules; empty otherwise
     *
     * @param string $url
     * @return string
     */
    private function httpsAddress(string $url): string
    {
        $url = trim($url);
        $fits = $url !== ''
            && strlen($url) <= TrackerRules::MAX_PROVIDER_URL_LENGTH
            && strncasecmp($url, self::HTTPS_PREFIX, strlen(self::HTTPS_PREFIX)) === 0
            && mb_check_encoding($url, 'UTF-8')
            && preg_match(self::NOT_IN_URL, $url) === 0
            && preg_match(self::CONTROL, $url) === 0
            && filter_var($url, FILTER_VALIDATE_URL) !== false;

        return $fits ? $url : '';
    }

    /**
     * The code when it names an active category that is not the essential one; empty otherwise
     *
     * @param string $code
     * @return string
     */
    private function offeredCategory(string $code): string
    {
        $code = trim($code);
        if ($code === '') {
            return '';
        }
        foreach ($this->categories->getList() as $category) {
            if ($category->getCode() === $code) {
                return $category->isActive() && !$category->isEssential() ? $code : '';
            }
        }

        return '';
    }
}
