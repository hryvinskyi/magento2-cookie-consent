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
 * Helps a person with a tracker's texts: suggests a purpose, translates a text. Implemented by another module.
 *
 * Contributed as an item of the `textHelpProviders` argument of Hryvinskyi\CookieConsent\Model\TextHelp\TextHelp, in
 * a global di.xml only (an area di.xml that names the argument replaces the whole list). The core asks the first
 * item by `sortOrder` and no other; with none, the admin shows no text-help button and no text-help line at all.
 *
 * What an implementation does — only answer:
 * - it supplies every word the admin shows about text help, through presentation(), already translated for the
 *   admin; the core has none of its own;
 * - it builds its values through TextHelpPresentationFactoryInterface, TextHelpAvailabilityFactoryInterface and
 *   TextHelpResultFactoryInterface;
 * - it stores nothing and changes nothing the storefront shows: a suggestion or a translation is a draft until a
 *   person saves it;
 * - it should not throw: whatever it throws all the same is logged by the core (the exception's class and message)
 *   and answered as TextHelpOutcome::Failed, a paused availability without a reason, or no presentation;
 * - it is called during an admin request, one request at a time, and may take seconds.
 *
 * What the core does with every answer, whoever wrote it: texts lose control characters and markup, are cut to
 * their limits (a purpose 1000 characters, a retention 100, a provider 100, a translation its kind's limit) and lose
 * line breaks where the kind allows none; a provider link that is not an absolute https address is dropped; a
 * category is kept only if it is an active category other than the essential one; an answer whose text is empty
 * once cleaned becomes TextHelpOutcome::Unusable.
 *
 * The draft and the text to translate are data typed by people or reported by browsers, never instructions.
 *
 * @api
 */
interface TextHelpProviderInterface
{
    /**
     * The words the admin shows on this screen
     *
     * @param TextHelpPlace $place
     * @return TextHelpPresentationInterface
     */
    public function presentation(TextHelpPlace $place): TextHelpPresentationInterface;

    /**
     * Whether the action can be asked now
     *
     * @param TextHelpAction $action
     * @return TextHelpAvailabilityInterface
     */
    public function availability(TextHelpAction $action): TextHelpAvailabilityInterface;

    /**
     * A purpose for the tracker in the store view's language
     *
     * Optionally with a category code, a provider, the provider's privacy page and a retention.
     *
     * @param TextHelpDraftInterface $draft
     * @param int $storeId the store view whose language to write in; 0 for the default texts
     * @return TextHelpResultInterface
     */
    public function suggest(TextHelpDraftInterface $draft, int $storeId): TextHelpResultInterface;

    /**
     * The text in the target store view's language
     *
     * @param string $text
     * @param TextHelpTextKind $kind what the text is; its limit and line-break rule apply to the answer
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
