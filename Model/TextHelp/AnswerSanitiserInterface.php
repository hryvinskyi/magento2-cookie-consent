<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\TextHelp;

use Hryvinskyi\CookieConsent\Api\Data\TextHelpResultInterface;
use Hryvinskyi\CookieConsent\Api\Data\TextHelpTextKind;

/**
 * Makes what text help answered fit to show and to save, whoever answered
 */
interface AnswerSanitiserInterface
{
    /**
     * The answer to a request for a purpose, cleaned
     *
     * @param TextHelpResultInterface $answer
     * @return TextHelpResultInterface
     */
    public function suggestion(TextHelpResultInterface $answer): TextHelpResultInterface;

    /**
     * The answer to a request for a translation, cleaned to the rules of its kind
     *
     * @param TextHelpResultInterface $answer
     * @param TextHelpTextKind $kind
     * @return TextHelpResultInterface
     */
    public function translation(TextHelpResultInterface $answer, TextHelpTextKind $kind): TextHelpResultInterface;
}
