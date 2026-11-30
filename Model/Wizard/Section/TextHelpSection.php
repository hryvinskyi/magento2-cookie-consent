<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Wizard\Section;

use Hryvinskyi\CookieConsent\Api\Data\TextHelpAction;
use Hryvinskyi\CookieConsent\Api\Data\TextHelpPlace;
use Hryvinskyi\CookieConsent\Api\Data\TextHelpPresentationInterface;
use Hryvinskyi\CookieConsent\Api\TextHelpInterface;
use Hryvinskyi\CookieConsent\Model\Admin\TextHelp\TextHelpLinks;
use Hryvinskyi\CookieConsent\Model\Wizard\DataSectionInterface;

/**
 * Text help in the Texts step: whether it is there, the words the step shows for it, whether a translation can be
 * asked now, and the address to ask at
 *
 * With nothing implementing text help, or with no words for the step, the section is `{"present": false}` and
 * nothing else, and the step shows no text-help action. Otherwise it is
 * `{"present": true, "presentation": {...}, "availability": {"state", "reason", "setUp", "link"}, "endpoint"}`: the
 * words come from the implementation, already translated for the admin user; `setUp` is the link to where text help
 * is set up, or null when the admin may not open one; `link` is where a paused translation's pause is lifted, or
 * null; `endpoint` is the admin address of the translate action, with the session's secret key. Every word of the
 * step's text-help action comes from here, so the step names nobody.
 */
class TextHelpSection implements DataSectionInterface
{
    public const KEY = 'textHelp';
    public const TRANSLATE_ROUTE = 'hryvinskyi_cookieconsent/texthelp/translate';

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
     * @inheritDoc
     */
    public function getKey(): string
    {
        return self::KEY;
    }

    /**
     * @inheritDoc
     */
    public function getData(): array
    {
        $presentation = $this->textHelp->isPresent()
            ? $this->textHelp->presentation(TextHelpPlace::SetupTexts)
            : null;
        if ($presentation === null) {
            return ['present' => false];
        }
        $availability = $this->textHelp->availability(TextHelpAction::Translate);

        return [
            'present' => true,
            'presentation' => $this->presentation($presentation),
            'availability' => [
                'state' => $availability->getStatus()->value,
                'reason' => $availability->getReason(),
                'setUp' => $this->links->setUp($presentation),
                'link' => $this->links->paused($availability),
            ],
            'endpoint' => $this->links->address(self::TRANSLATE_ROUTE),
        ];
    }

    /**
     * The words the step shows, by name
     *
     * @param TextHelpPresentationInterface $presentation
     * @return array<string, string>
     */
    private function presentation(TextHelpPresentationInterface $presentation): array
    {
        return [
            'translateLabel' => $presentation->getTranslateLabel(),
            'busyLabel' => $presentation->getBusyLabel(),
            'progressLabel' => $presentation->getProgressLabel(),
            'attribution' => $presentation->getAttribution(),
            'attributionNote' => $presentation->getAttributionNote(),
            'discardLabel' => $presentation->getDiscardLabel(),
            'notSetUpText' => $presentation->getNotSetUpText(),
            'setUpLabel' => $presentation->getSetUpLabel(),
        ];
    }
}
