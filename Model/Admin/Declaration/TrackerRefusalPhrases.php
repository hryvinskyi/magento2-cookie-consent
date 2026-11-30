<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Admin\Declaration;

use Hryvinskyi\CookieConsent\Api\Exception\InvalidPatternReason;
use Hryvinskyi\CookieConsent\Api\Exception\TrackerRuleReason;
use Magento\Framework\Phrase;

/**
 * The words for every reason a tracker write of the Declaration page can be refused for
 *
 * One phrase per case of the tracker rules' reasons and one for a tracker that is not stored, and one per case of the
 * reasons a name is outside the grammar: a reason the server can answer is never left without words. The island
 * reads a reason as `declaration.trackers.refused.<reason>`, and a name's own reason as
 * `declaration.trackers.pattern.<reason>`.
 */
class TrackerRefusalPhrases
{
    /** The prefix of each refusal's phrase key in the page's wording */
    public const KEY_PREFIX = 'declaration.trackers.refused.';

    /** The prefix of each name reason's phrase key in the page's wording */
    public const PATTERN_KEY_PREFIX = 'declaration.trackers.pattern.';

    /**
     * The refusals' words, keyed by the reason's value
     *
     * @return array<string, Phrase>
     */
    public function phrases(): array
    {
        return [
            TrackerRuleReason::PatternInvalid->value => __('This name cannot be declared. Check it and try again.'),
            TrackerRuleReason::KindChanged->value => __('The kind of a saved tracker cannot change.'),
            TrackerRuleReason::OriginChanged->value => __('Where a tracker came from cannot change.'),
            TrackerRuleReason::RequiredChanged->value => __('Whether the shop needs a tracker cannot change.'),
            TrackerRuleReason::PatternTaken->value => __(
                'The declaration already lists a tracker of this kind with this name.'
            ),
            TrackerRuleReason::CategoryUnknown->value => __('This category no longer exists. Reload the page.'),
            TrackerRuleReason::RequiredLocked->value => __(
                'The shop needs this tracker, so its name, category and provider stay as they are and it cannot '
                . 'be removed.'
            ),
            TrackerRuleReason::OriginInvalid->value => __('Where the tracker came from is not valid.'),
            TrackerRuleReason::ConfidenceInvalid->value => __('How sure the proposal was is not valid.'),
            TrackerRuleReason::ProviderInvalid->value => __(
                'Keep the provider to 100 characters, without line breaks or control characters.'
            ),
            TrackerRuleReason::ProviderUrlInvalid->value => __(
                'The privacy page must be an address that starts with https:// and has at most 1024 characters.'
            ),
            TrackerRuleReason::TextStore->value => __('This store view no longer exists. Reload the page.'),
            TrackerRuleReason::PurposeInvalid->value => __(
                'Keep the purpose to 1000 characters, without control characters.'
            ),
            TrackerRuleReason::RetentionInvalid->value => __(
                'Keep this to 100 characters, without line breaks or control characters.'
            ),
            TrackerWrites::UNKNOWN_TRACKER => __('The tracker no longer exists. Reload the page to see the list.'),
        ];
    }

    /**
     * The words of the reasons a name is outside the grammar, keyed by the reason's value
     *
     * @return array<string, Phrase>
     */
    public function patternPhrases(): array
    {
        return [
            InvalidPatternReason::Empty->value => __('Enter the name of the cookie or storage key.'),
            InvalidPatternReason::TooShort->value => __('This name is too short.'),
            InvalidPatternReason::TooLong->value => __('Keep the name to 128 characters at most.'),
            InvalidPatternReason::Character->value => __(
                'A name holds plain visible characters only: no spaces, commas, semicolons or equals signs.'
            ),
            InvalidPatternReason::Wildcards->value => __(
                'Use at most three * in a name, and never two in a row.'
            ),
            InvalidPatternReason::Host->value => __('The host of this name is not valid.'),
            InvalidPatternReason::Path->value => __('The path of this name is not valid.'),
            InvalidPatternReason::CategoryCode->value => __('The category code is not valid.'),
        ];
    }
}
