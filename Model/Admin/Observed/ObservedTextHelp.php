<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Admin\Observed;

use Hryvinskyi\CookieConsent\Api\Data\TextHelpAction;
use Hryvinskyi\CookieConsent\Api\Data\TextHelpPlace;
use Hryvinskyi\CookieConsent\Api\TextHelpInterface;
use Hryvinskyi\CookieConsent\Model\Admin\TextHelp\TextHelpLinks;

/**
 * Text help in the Observed drawer: whether it is there, the words the drawer shows for it, and whether a purpose can
 * be suggested now
 *
 * With nothing implementing text help, or no words for the drawer, it is `{"present": false}` and nothing else, and
 * the drawer shows no text-help action. Otherwise it is `{"present": true, "presentation": {...}, "setUp": {"label",
 * "url"} or null, "availability": {"suggest": {"state", "reason", "link"}}}`: the drawer only suggests, a waiting name
 * has no texts to translate; `link` is where a paused action's pause is lifted, or null. The drawer asks one text at a
 * time, so the label of a run of several texts is not printed. Every word comes from the implementation, already
 * translated for the admin user, so the page names nobody.
 *
 * @phpstan-import-type Link from TextHelpLinks
 * @phpstan-type Present array{present: true, presentation: array<string, string>, setUp: Link|null,
 *     availability: array{suggest: array{state: string, reason: string, link: Link|null}}}
 */
class ObservedTextHelp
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
     * The drawer's text help
     *
     * @return array{present: false}|Present
     */
    public function data(): array
    {
        $presentation = $this->textHelp->isPresent()
            ? $this->textHelp->presentation(TextHelpPlace::Observed)
            : null;
        if ($presentation === null) {
            return ['present' => false];
        }
        $suggest = $this->textHelp->availability(TextHelpAction::Suggest);

        return [
            'present' => true,
            'presentation' => [
                'suggestLabel' => $presentation->getSuggestLabel(),
                'suggestAgainLabel' => $presentation->getSuggestAgainLabel(),
                'busyLabel' => $presentation->getBusyLabel(),
                'attribution' => $presentation->getAttribution(),
                'attributionNote' => $presentation->getAttributionNote(),
                'discardLabel' => $presentation->getDiscardLabel(),
                'notSetUpText' => $presentation->getNotSetUpText(),
            ],
            'setUp' => $this->links->setUp($presentation),
            'availability' => [
                'suggest' => [
                    'state' => $suggest->getStatus()->value,
                    'reason' => $suggest->getReason(),
                    'link' => $this->links->paused($suggest),
                ],
            ],
        ];
    }
}
