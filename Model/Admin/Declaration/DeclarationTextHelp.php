<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Admin\Declaration;

use Hryvinskyi\CookieConsent\Api\Data\TextHelpAction;
use Hryvinskyi\CookieConsent\Api\Data\TextHelpPlace;
use Hryvinskyi\CookieConsent\Api\Data\TextHelpPresentationInterface;
use Hryvinskyi\CookieConsent\Api\TextHelpInterface;
use Hryvinskyi\CookieConsent\Model\Admin\TextHelp\TextHelpLinks;
use Hryvinskyi\CookieConsent\Model\Wizard\Section\TextHelpSection;

/**
 * Text help on the Declaration page: whether it is there, the words the page shows for it, whether each action can
 * be asked now, and the address a translation is asked at
 *
 * With nothing implementing text help, or no words for the page, it is `{"present": false}` and nothing else, and the
 * page shows no text-help action. Otherwise it is `{"present": true, "presentation": {...}, "setUp": {"label", "url"}
 * or null, "availability": {"suggest": {"state", "reason", "link"}, "translate": {...}}, "translate": "<address>"}`;
 * `link` is where a paused action's pause is lifted, or null. The drawer asks one text at a time, so the label of a
 * run of several texts is not printed. Every word comes from the implementation, already translated for the admin
 * user, so the page names nobody.
 *
 * @phpstan-import-type Link from TextHelpLinks
 * @phpstan-type Availability array{state: string, reason: string, link: Link|null}
 * @phpstan-type Present array{present: true, presentation: array<string, string>,
 *     setUp: Link|null, availability: array<string, Availability>, translate: string}
 */
class DeclarationTextHelp
{
    /**
     * @param TextHelpInterface $textHelp
     * @param TextHelpLinks $links
     */
    public function __construct(
        private readonly TextHelpInterface $textHelp,
        private readonly TextHelpLinks $links
    ) {
    }

    /**
     * The page's text help
     *
     * @return array{present: false}|Present
     */
    public function data(): array
    {
        $presentation = $this->textHelp->isPresent()
            ? $this->textHelp->presentation(TextHelpPlace::Declaration)
            : null;
        if ($presentation === null) {
            return ['present' => false];
        }

        $availability = [];
        foreach (TextHelpAction::cases() as $action) {
            $answer = $this->textHelp->availability($action);
            $availability[$action->value] = [
                'state' => $answer->getStatus()->value,
                'reason' => $answer->getReason(),
                'link' => $this->links->paused($answer),
            ];
        }

        return [
            'present' => true,
            'presentation' => $this->words($presentation),
            'setUp' => $this->links->setUp($presentation),
            'availability' => $availability,
            'translate' => $this->links->address(TextHelpSection::TRANSLATE_ROUTE),
        ];
    }

    /**
     * The words the page shows, by name
     *
     * @param TextHelpPresentationInterface $presentation
     * @return array<string, string>
     */
    private function words(TextHelpPresentationInterface $presentation): array
    {
        return [
            'suggestLabel' => $presentation->getSuggestLabel(),
            'suggestAgainLabel' => $presentation->getSuggestAgainLabel(),
            'translateLabel' => $presentation->getTranslateLabel(),
            'busyLabel' => $presentation->getBusyLabel(),
            'attribution' => $presentation->getAttribution(),
            'attributionNote' => $presentation->getAttributionNote(),
            'discardLabel' => $presentation->getDiscardLabel(),
            'notSetUpText' => $presentation->getNotSetUpText(),
        ];
    }
}
