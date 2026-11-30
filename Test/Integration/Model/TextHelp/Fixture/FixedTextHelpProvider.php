<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Integration\Model\TextHelp\Fixture;

use Hryvinskyi\CookieConsent\Api\Data\TextHelpAction;
use Hryvinskyi\CookieConsent\Api\Data\TextHelpAvailabilityInterface;
use Hryvinskyi\CookieConsent\Api\Data\TextHelpDraftInterface;
use Hryvinskyi\CookieConsent\Api\Data\TextHelpPlace;
use Hryvinskyi\CookieConsent\Api\Data\TextHelpPresentationInterface;
use Hryvinskyi\CookieConsent\Api\Data\TextHelpResultInterface;
use Hryvinskyi\CookieConsent\Api\Data\TextHelpTextKind;
use Hryvinskyi\CookieConsent\Api\TextHelpAvailabilityFactoryInterface;
use Hryvinskyi\CookieConsent\Api\TextHelpPresentationFactoryInterface;
use Hryvinskyi\CookieConsent\Api\TextHelpProviderInterface;
use Hryvinskyi\CookieConsent\Api\TextHelpResultFactoryInterface;

/**
 * A text-help provider built by the container from the module's factory ports, as another module's would be
 *
 * It words its presentation after the place, offers suggestions, pauses translations, and answers with texts the
 * core has to clean: markup, a line break in a single-line text, a category no store has.
 */
class FixedTextHelpProvider implements TextHelpProviderInterface
{
    public const PAUSED_REASON = 'Paused for the test';

    /**
     * @param TextHelpPresentationFactoryInterface $presentations
     * @param TextHelpAvailabilityFactoryInterface $availabilities
     * @param TextHelpResultFactoryInterface $results
     */
    public function __construct(
        private readonly TextHelpPresentationFactoryInterface $presentations,
        private readonly TextHelpAvailabilityFactoryInterface $availabilities,
        private readonly TextHelpResultFactoryInterface $results
    ) {
    }

    /**
     * @inheritDoc
     */
    public function presentation(TextHelpPlace $place): TextHelpPresentationInterface
    {
        return $this->presentations->create(
            'Suggest for ' . $place->value,
            'Again',
            'Translate',
            'Working',
            '%1 of %2',
            'Suggested',
            'Read it',
            'Discard',
            'Not set up',
            'Set up',
            'fixture/setup/index',
            ['place' => $place->value]
        );
    }

    /**
     * @inheritDoc
     */
    public function availability(TextHelpAction $action): TextHelpAvailabilityInterface
    {
        return $action === TextHelpAction::Suggest
            ? $this->availabilities->available()
            : $this->availabilities->paused(self::PAUSED_REASON);
    }

    /**
     * @inheritDoc
     */
    public function suggest(TextHelpDraftInterface $draft, int $storeId): TextHelpResultInterface
    {
        return $this->results->suggested(
            '<b>Keeps</b> the session of ' . $draft->getName(),
            'no_such_category',
            'Fixture',
            'https://fixture.test/privacy',
            "Session\nonly"
        );
    }

    /**
     * @inheritDoc
     */
    public function translate(
        string $text,
        TextHelpTextKind $kind,
        int $fromStoreId,
        int $toStoreId
    ): TextHelpResultInterface {
        return $this->results->translated("Übersetzt:\n" . $text);
    }
}
