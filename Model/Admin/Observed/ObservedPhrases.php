<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Admin\Observed;

use Hryvinskyi\CookieConsent\Api\Exception\BlockingRuleReason;
use Hryvinskyi\CookieConsent\Api\Exception\TrackerRuleReason;
use Hryvinskyi\CookieConsent\Model\Admin\Declaration\TrackerRefusalPhrases;
use Hryvinskyi\CookieConsent\Model\Admin\Rules\RuleRefusalPhrases;
use Hryvinskyi\CookieConsent\ViewModel\Admin\PagePhrasesInterface;
use Magento\Framework\Phrase;

/**
 * The Observed island's wording, translated when read
 *
 * Exactly the keys the island asks for. A text that depends on a count has a key per plural form (`.one`, `.other`);
 * a translation adds the forms its language needs. `%1` … `%n` are filled by the island. A refusal of the tracker
 * rules or of the blocking rule rules reads as the Declaration and the Blocking rules pages word it, one key per
 * reason. Nothing here names how many days a name is kept or from how many visits names are reported: the island
 * words both from the settings.
 */
class ObservedPhrases implements PagePhrasesInterface
{
    private const TRACKER_REFUSAL_PREFIX = 'observed.refused.tracker.';
    private const RULE_REFUSAL_PREFIX = 'observed.refused.rule.';

    /**
     * @param TrackerRefusalPhrases $trackerRefusals
     * @param RuleRefusalPhrases $ruleRefusals
     */
    public function __construct(
        private readonly TrackerRefusalPhrases $trackerRefusals,
        private readonly RuleRefusalPhrases $ruleRefusals
    ) {
    }

    /**
     * @inheritDoc
     */
    public function getPhrases(): array
    {
        $phrases = $this->page() + $this->drawer() + $this->lists() + $this->refusals();
        ksort($phrases, SORT_STRING);

        return array_map(static fn (Phrase $phrase): string => (string) $phrase, $phrases);
    }

    /**
     * The header, the tabs, the filters, the table, the bulk bar and the messages
     *
     * @return array<string, Phrase>
     */
    private function page(): array
    {
        return [
            'page.failure.expired' => __('Your admin session has ended. Reload the page and sign in again.'),
            'page.failure.forbidden' => __('Your role does not allow this.'),
            'observed.collecting.every' => __('Collecting from every visit'),
            'observed.collecting.oneIn' => __('Collecting from 1 in %1 visits'),
            'observed.collecting.none' => __('Collecting what the server sees; no browser reports'),
            'observed.collecting.off' => __('Not collecting'),
            'observed.settings' => __('Collection settings'),
            'observed.card.label' => __('Observed trackers'),
            'observed.tabs.label' => __('Observed trackers'),
            'observed.tab.waiting' => __('New'),
            'observed.tab.declared' => __('Added to the declaration'),
            'observed.tab.ignored' => __('Ignored'),
            'observed.filter.flagged' => __('Set without consent'),
            'observed.filter.search' => __('Search by name or host'),
            'observed.table.label' => __('New trackers'),
            'observed.col.name' => __('Name'),
            'observed.col.setBy' => __('Set by'),
            'observed.col.seen' => __('Seen in 7 days'),
            'observed.col.when' => __('When it is set'),
            'observed.col.suggested' => __('Suggested'),
            'observed.kind.cookie' => __('Cookie'),
            'observed.kind.indexed_db' => __('IndexedDB'),
            'observed.kind.local_storage' => __('Local storage'),
            'observed.kind.pixel' => __('Pixel'),
            'observed.kind.session_storage' => __('Session storage'),
            'observed.row.kindKept' => __('%1 · kept for %2'),
            'observed.row.byShop' => __('This shop'),
            'observed.row.byUnknown' => __('Unknown'),
            'observed.row.ownPages' => __('set by the shop’s own pages'),
            'observed.row.visits.one' => __('%1 visit'),
            'observed.row.visits.other' => __('%1 visits'),
            'observed.row.noMatch' => __('No match'),
            'observed.row.refused' => __('Not added: %1'),
            'observed.share.visits' => __('%1'),
            'observed.share.reports' => __('%1 of reports'),
            'observed.flag.before' => __('Before a choice'),
            'observed.flag.refused' => __('After “Reject all”'),
            'observed.flag.allowed' => __('After it was allowed'),
            'observed.flag.unknown' => __('Not known'),
            'observed.more.one' => __('Show %1 more'),
            'observed.more.other' => __('Show %1 more'),
            'observed.footer.order' => __('Trackers set without consent come first, then the most widely seen.'),
            'observed.footer.every' => __('Reported from every visit.'),
            'observed.footer.oneIn' => __('Reported from 1 in %1 visits; the counts are scaled up.'),
            'observed.footer.none' => __('No browser reports; the counts are what the server saw itself.'),
            'observed.footer.reports' => __(
                'Shares are of the visits that reported a name; count visits to see shares of all visits.'
            ),
            'observed.footer.countVisits' => __('Count visits'),
            'observed.noMatch.title' => __('No tracker matches the filter.'),
            'observed.empty.waiting.title' => __('Nothing new'),
            'observed.empty.waiting.text' => __(
                'Everything browsers reported in the last 7 days is in the declaration or ignored. New names '
                . 'appear here as soon as they are seen.'
            ),
            'observed.bulk.label' => __('Selected trackers'),
            'observed.bulk.selected.one' => __('%1 selected'),
            'observed.bulk.selected.other' => __('%1 selected'),
            'observed.bulk.category' => __('Category for the selected trackers'),
            'observed.bulk.categoryPlaceholder' => __('Category…'),
            'observed.bulk.add' => __('Add to declaration'),
            'observed.bulk.adding' => __('Adding…'),
            'observed.bulk.ignore' => __('Ignore'),
            'observed.bulk.clear' => __('Clear selection'),
            'observed.added.held' => __('%1 was added to %2, and %3 is held back until %2 is allowed.'),
            'observed.added.existing' => __('%1 was added to %2. %3 is already held back by %4 (%5).'),
            'observed.added.existingOff' => __('%1 was added to %2. %3 has the rule %4 (%5), which is switched off.'),
            'observed.added.plain' => __('%1 was added to %2.'),
            'observed.added.already' => __('%1 is already in the declaration as %2, so nothing was added.'),
            'observed.added.many.one' => __('%1 tracker was added to %2.'),
            'observed.added.many.other' => __('%1 trackers were added to %2.'),
            'observed.added.manyRefused.one' => __('%1 could not be added and stays selected.'),
            'observed.added.manyRefused.other' => __('%1 could not be added and stay selected.'),
            'observed.added.revision' => __(
                'Visitors who already chose are asked again only after you raise the revision.'
            ),
            'observed.decided.gone' => __('%1 is no longer in the inbox: someone else decided it, or it was dropped.'),
            'observed.decided.notWaiting' => __('Someone else decided %1 first.'),
            'observed.dismiss' => __('Dismiss'),
            'observed.raise.ask' => __('Ask everyone again'),
            'observed.raise.busy' => __('Asking…'),
            'observed.raise.cancel' => __('Cancel'),
            'observed.raise.confirm' => __(
                'Ask every visitor again? Everyone who already chose sees the banner again and is asked about the '
                . 'trackers added since.'
            ),
            'observed.raise.done' => __('Every visitor is asked again under revision %1.'),
            'observed.raise.exhausted' => __('The revision cannot be raised any further.'),
            'observed.raise.unknownRevision' => __('The revision changed meanwhile. Reload the page.'),
            'observed.raise.failed' => __('Visitors could not be asked again. Try again.'),
            'observed.failed.list' => __(
                'The list could not be loaded. The reports themselves are safe; nothing was lost.'
            ),
            'observed.failed.more' => __('More trackers could not be loaded. Try again.'),
            'observed.failed.declareMany' => __(
                'The selected trackers could not be added. Nothing was saved; try again.'
            ),
            'observed.failed.ignoreMany' => __('The selected trackers could not be ignored. Try again.'),
            'observed.failed.start' => __('Collection could not be switched on. Try again.'),
            'observed.failed.restore' => __('It could not be restored. Try again.'),
            'observed.failed.undo' => __('It could not be undone. Try again.'),
            'observed.failed.review' => __('It could not be marked as reviewed. Try again.'),
            'observed.retry' => __('Try again'),
            'observed.off.title' => __('Nothing is being collected'),
            'observed.off.text' => __(
                'When collection is on, visitors’ browsers report the names of cookies and storage entries that '
                . 'the declaration does not list. Names only: no values, no IP address, nothing that identifies a '
                . 'visitor.'
            ),
            'observed.off.start' => __('Start collecting'),
            'observed.off.starting' => __('Starting…'),
            'observed.off.noPermission' => __('An administrator who may change the settings can switch it on.'),
            'observed.started.on' => __('Collection is on. New names appear here as browsers report them.'),
            'observed.started.offWebsites' => __('Collection is on, but these websites still switch it off: %1.'),
            'observed.privacy.one' => __(
                'Browsers report names only: no values, no IP address, nothing that identifies a visitor. A name is '
                . 'dropped after %1 day without a sighting.'
            ),
            'observed.privacy.other' => __(
                'Browsers report names only: no values, no IP address, nothing that identifies a visitor. A name is '
                . 'dropped after %1 days without a sighting.'
            ),
        ];
    }

    /**
     * The drawer of a waiting name
     *
     * @return array<string, Phrase>
     */
    private function drawer(): array
    {
        return [
            'observed.drawer.recognised' => __('Recognised · %1'),
            'observed.drawer.recognisedPlain' => __('Recognised'),
            'observed.drawer.unknown' => __('Not recognised'),
            'observed.drawer.pattern' => __('Declared as %1'),
            'observed.drawer.flag.before.visits' => __('Set before a choice on %1 of visits.'),
            'observed.drawer.flag.before.reports' => __(
                'Set before a choice on %1 of the visits that reported a name.'
            ),
            'observed.drawer.flag.refused.visits' => __('Still set after “Reject all” on %1 of visits.'),
            'observed.drawer.flag.refused.reports' => __(
                'Still set after “Reject all” on %1 of the visits that reported a name.'
            ),
            'observed.drawer.flag.host' => __('Nothing holds back %1.'),
            'observed.drawer.flag.own' => __(
                'The shop’s own code sets it, so that code has to wait for consent; a blocking rule cannot hold it '
                . 'back.'
            ),
            'observed.fact.firstSeen' => __('First seen'),
            'observed.fact.lastSeen' => __('Last seen'),
            'observed.fact.today' => __('Today'),
            'observed.fact.inDays' => __('In 7 days'),
            'observed.fact.inDaysValue' => __('%1 · %2'),
            'observed.fact.stores' => __('Store views'),
            'observed.fact.noStores' => __('None reported'),
            'observed.drawer.seenOn' => __('Seen on'),
            'observed.drawer.setBy.host' => __('Set by a script from %1.'),
            'observed.drawer.setBy.own' => __('Set by the shop’s own pages, not by a script from another host.'),
            'observed.field.category' => __('Category'),
            'observed.field.categoryPlaceholder' => __('Choose…'),
            'observed.field.categoryRequired' => __(
                'Choose a category. Visitors allow or refuse trackers by category.'
            ),
            'observed.field.block' => __('Also add a blocking rule'),
            'observed.field.blockLine' => __('Hold back %1 until %2 is allowed.'),
            'observed.field.blockAnyCategory' => __('its category'),
            'observed.field.provider' => __('Provider'),
            'observed.field.providerPlaceholder' => __('Who sets it'),
            'observed.field.purpose' => __('Purpose'),
            'observed.field.purposePlaceholder' => __('What it is for, in words a visitor understands'),
            'observed.field.keptFor' => __('Kept for'),
            'observed.field.keptForCatalogue' => __('From the built-in list'),
            'observed.drawer.add' => __('Add to declaration'),
            'observed.drawer.adding' => __('Adding…'),
            'observed.drawer.ignore' => __('Ignore'),
            'observed.drawer.position' => __('%1 of %2'),
            'observed.help.unanswered' => __('No purpose was suggested. Try again later.'),
            'observed.help.failed' => __('No purpose could be suggested. Try again.'),
            'observed.failed.declare' => __('It could not be added. Nothing was saved; try again.'),
            'observed.failed.ignoreOne' => __('It could not be ignored. Try again.'),
        ];
    }

    /**
     * The Added and Ignored tabs
     *
     * @return array<string, Phrase>
     */
    private function lists(): array
    {
        return [
            'observed.list.label.declared' => __('Trackers added to the declaration'),
            'observed.list.label.ignored' => __('Ignored names'),
            'observed.list.loading' => __('Loading…'),
            'observed.list.automatic' => __('Added automatically · not reviewed'),
            'observed.list.added' => __('Added %1 by %2'),
            'observed.list.addedNobody' => __('Added %1'),
            'observed.list.ignored' => __('Ignored %1 by %2'),
            'observed.list.ignoredNobody' => __('Ignored %1'),
            'observed.list.undo' => __('Undo'),
            'observed.list.review' => __('Mark as reviewed'),
            'observed.list.open' => __('Open in Declaration'),
            'observed.list.restore' => __('Restore'),
            'observed.ignored.note' => __('An ignored name is not reported again. Restore puts it back under New.'),
            'observed.undo.confirm' => __(
                'Undo %1? The tracker is removed and the name waits again under New. It is never added '
                . 'automatically again.'
            ),
            'observed.undo.yes' => __('Undo it'),
            'observed.undo.cancel' => __('Keep it'),
            'observed.empty.declared.title' => __('Nothing added yet'),
            'observed.empty.declared.text' => __('Names added to the declaration from here are listed here.'),
            'observed.empty.ignored.title' => __('Nothing ignored'),
            'observed.empty.ignored.text' => __('Names you ignore are listed here and are not reported again.'),
            'observed.rejected.unknown_observation' => __('It is no longer in the inbox. Reload the page.'),
            'observed.rejected.not_ignored' => __('It is no longer ignored. Reload the page.'),
            'observed.rejected.unknown_tracker' => __('The tracker no longer exists. Reload the page.'),
            'observed.rejected.not_undoable' => __('It was reviewed meanwhile, so it cannot be undone.'),
            'observed.rejected.tracker_refused' => __('The declaration keeps this tracker.'),
        ];
    }

    /**
     * Why a declaration was refused
     *
     * The inbox's own reasons, then one key per reason of the tracker rules and of the blocking rule rules.
     *
     * @return array<string, Phrase>
     */
    private function refusals(): array
    {
        $phrases = [
            'observed.refused.pattern_mismatch' => __(
                'The name in the declaration does not match the observed name.'
            ),
            'observed.refused.failed' => __('It could not be saved. Nothing was added; try again.'),
            'observed.refused.tracker' => __('The declaration refused this tracker.'),
            'observed.refused.rule' => __(
                'The blocking rule for the host was refused, so nothing was added. Untick it or try again.'
            ),
        ];
        $trackerWords = $this->trackerRefusals->phrases();
        foreach (TrackerRuleReason::cases() as $reason) {
            $phrases[self::TRACKER_REFUSAL_PREFIX . $reason->value] = $trackerWords[$reason->value]
                ?? $phrases['observed.refused.tracker'];
        }
        $ruleWords = $this->ruleRefusals->phrases();
        foreach (BlockingRuleReason::cases() as $reason) {
            $phrases[self::RULE_REFUSAL_PREFIX . $reason->value] = $ruleWords[$reason->value]
                ?? $phrases['observed.refused.rule'];
        }

        return $phrases;
    }
}
