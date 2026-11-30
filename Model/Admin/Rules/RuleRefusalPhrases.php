<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Admin\Rules;

use Hryvinskyi\CookieConsent\Api\Exception\BlockingRuleReason;
use Hryvinskyi\CookieConsent\Api\Exception\InvalidPatternReason;
use Magento\Framework\Phrase;

/**
 * The words for every reason a blocking rule write of the Blocking rules page can be refused for
 *
 * One phrase per case of the blocking rule rules' reasons, one for a rule that is not stored, and one for an address
 * another rule already has when that rule is named (`%1` the address, `%2` the rule); and one phrase per case of the
 * address grammar's reasons, which say what is wrong with an address the rules refused as invalid. A reason the
 * server can answer is never left without words. The island reads them as `rules.refused.<reason>` and
 * `rules.pattern.<reason>`.
 */
class RuleRefusalPhrases
{
    /** The prefix of each refusal's phrase key in the page's wording */
    public const KEY_PREFIX = 'rules.refused.';

    /** The prefix of each address refusal's phrase key in the page's wording */
    public const PATTERN_KEY_PREFIX = 'rules.pattern.';

    /** The refusal of an address that another rule has, naming that rule */
    public const PATTERN_TAKEN_BY = 'pattern_taken_by';

    /**
     * The refusals' words, keyed by the reason's value
     *
     * @return array<string, Phrase>
     */
    public function phrases(): array
    {
        return [
            BlockingRuleReason::PatternInvalid->value => __('This address cannot be used.'),
            BlockingRuleReason::TargetChanged->value => __(
                'The kind of a rule cannot change. Add a new rule of the other kind.'
            ),
            BlockingRuleReason::PatternTaken->value => __('Another rule already has one of these addresses.'),
            BlockingRuleReason::CategoryUnknown->value => __(
                'This category no longer exists. Reload the page to see the categories.'
            ),
            BlockingRuleReason::LabelInvalid->value => __(
                'Keep the name to 100 characters, without line breaks or control characters.'
            ),
            BlockingRuleReason::PatternsEmpty->value => __('A rule needs at least one address.'),
            BlockingRuleReason::PatternsTooMany->value => __('A rule can hold at most 10 addresses.'),
            BlockingRuleReason::PatternDuplicate->value => __('The same address is entered twice.'),
            BlockingRuleReason::PlaceholderTitleInvalid->value => __(
                'Keep what it is called to 100 characters, without line breaks or control characters.'
            ),
            BlockingRuleReason::ProviderInvalid->value => __(
                'The provider name is too long or holds a control character.'
            ),
            RuleWrites::UNKNOWN_RULE => __('The rule no longer exists. Reload the page to see the list.'),
            self::PATTERN_TAKEN_BY => __('The address %1 is already in the rule %2.'),
        ];
    }

    /**
     * The words for what is wrong with an address, keyed by the address grammar's reason value
     *
     * @return array<string, Phrase>
     */
    public function patternPhrases(): array
    {
        return [
            InvalidPatternReason::Empty->value => __(
                'Enter part of the address the script or embed is loaded from.'
            ),
            InvalidPatternReason::TooShort->value => __('A piece of text needs at least 4 characters.'),
            InvalidPatternReason::TooLong->value => __('A piece of text holds at most 256 characters.'),
            InvalidPatternReason::Character->value => __(
                'This holds a character that is not allowed here. Use printable ASCII characters.'
            ),
            InvalidPatternReason::Wildcards->value => __(
                'Only a leading *. is a wildcard: it takes the subdomains of the host after it.'
            ),
            InvalidPatternReason::Host->value => __(
                'The host is not valid. Use letters, digits, dots and hyphens, optionally starting with *.'
            ),
            InvalidPatternReason::Path->value => __(
                'The path after the host is not valid. Use printable characters, without ?, # or *.'
            ),
            InvalidPatternReason::CategoryCode->value => __('The category code is not valid.'),
        ];
    }
}
