<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Api;

use Hryvinskyi\CookieConsent\Api\Data\TextHelpAction;
use Hryvinskyi\CookieConsent\Api\Data\TextHelpAvailabilityInterface;
use Hryvinskyi\CookieConsent\Api\Data\TextHelpDraftInterface;
use Hryvinskyi\CookieConsent\Api\Data\TextHelpPlace;
use Hryvinskyi\CookieConsent\Api\Data\TextHelpPresentationInterface;
use Hryvinskyi\CookieConsent\Api\Data\TextHelpResultInterface;
use Hryvinskyi\CookieConsent\Api\Data\TextHelpTextKind;

/**
 * Text help as the admin screens ask for it: present only when a module implements TextHelpProviderInterface
 *
 * It asks the first provider by sort order and cleans every answer (see TextHelpProviderInterface). Nothing here
 * throws and nothing is stored. With no provider, isPresent() is false, presentation() is null, every action is
 * not configured and every request is answered TextHelpOutcome::NotConfigured; a screen then shows no text-help
 * button and no text-help line. A screen also shows nothing while presentation() is null.
 *
 * @api
 */
interface TextHelpInterface
{
    /**
     * Whether a module implements text help
     *
     * @return bool
     */
    public function isPresent(): bool;

    /**
     * The words this screen shows for text help
     *
     * @param TextHelpPlace $place
     * @return TextHelpPresentationInterface|null null when no module implements text help, or its words failed
     */
    public function presentation(TextHelpPlace $place): ?TextHelpPresentationInterface;

    /**
     * Whether the action can be asked now
     *
     * @param TextHelpAction $action
     * @return TextHelpAvailabilityInterface not configured with no provider; paused without a reason when the
     *     provider failed to say
     */
    public function availability(TextHelpAction $action): TextHelpAvailabilityInterface;

    /**
     * A purpose for the tracker, cleaned, in the store view's language
     *
     * @param TextHelpDraftInterface $draft
     * @param int $storeId the store view whose language to write in; 0 for the default texts
     * @return TextHelpResultInterface
     */
    public function suggest(TextHelpDraftInterface $draft, int $storeId): TextHelpResultInterface;

    /**
     * The text in the target store view's language, cleaned to its kind's rules
     *
     * @param string $text
     * @param TextHelpTextKind $kind
     * @param int $fromStoreId the store view the text is written for; 0 for the default texts
     * @param int $toStoreId the store view to write for; 0 for the default texts
     * @return TextHelpResultInterface
     */
    public function translate(
        string $text,
        TextHelpTextKind $kind,
        int $fromStoreId,
        int $toStoreId
    ): TextHelpResultInterface;
}
