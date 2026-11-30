<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Admin\Rules;

use Hryvinskyi\CookieConsent\ViewModel\Admin\PagePhrasesInterface;
use Magento\Framework\Phrase;

/**
 * The Blocking rules island's wording, translated when read
 *
 * Exactly the keys the island asks for: its own, one per reason a write can be refused for
 * (`rules.refused.<reason>`) and one per reason an address can be refused for (`rules.pattern.<reason>`), from the
 * refusal phrases. A text that depends on a count has a key per plural form (`.one`, `.other`); a translation adds the
 * forms its language needs. `%1` … `%n` are filled by the island.
 */
class RulesPhrases implements PagePhrasesInterface
{
    /**
     * @param RuleRefusalPhrases $refusals
     */
    public function __construct(private readonly RuleRefusalPhrases $refusals)
    {
    }

    /**
     * @inheritDoc
     */
    public function getPhrases(): array
    {
        $phrases = $this->own();
        foreach ($this->refusals->phrases() as $reason => $phrase) {
            $phrases[RuleRefusalPhrases::KEY_PREFIX . $reason] = $phrase;
        }
        foreach ($this->refusals->patternPhrases() as $reason => $phrase) {
            $phrases[RuleRefusalPhrases::PATTERN_KEY_PREFIX . $reason] = $phrase;
        }
        ksort($phrases, SORT_STRING);

        return array_map(static fn (Phrase $phrase): string => $phrase->render(), $phrases);
    }

    /**
     * The island's own phrases, by key
     *
     * @return array<string, Phrase>
     */
    private function own(): array
    {
        return $this->page() + $this->rows() + $this->panels() + $this->drawer() + $this->outcomes();
    }

    /**
     * The card, its states and its sub-line
     *
     * @return array<string, Phrase>
     */
    private function page(): array
    {
        return [
            'page.failure.expired' => __('Your admin session has ended. Reload the page and sign in again.'),
            'page.failure.forbidden' => __('Your role does not allow this.'),
            'rules.add' => __('Add a rule'),
            'rules.check' => __('Run the storefront check'),
            'rules.dismiss' => __('Dismiss'),
            'rules.empty.text' => __(
                'Without rules nothing is held back: every script and embed runs before a choice. Start from the '
                . 'hosts on the right, or add a rule by hand.'
            ),
            'rules.empty.title' => __('No rules yet'),
            'rules.failed.text' => __('The storefront keeps applying the rules as they were last saved.'),
            'rules.failed.title' => __('The rules could not be loaded'),
            'rules.failed.write' => __('The change could not be saved. The list shows what is stored.'),
            'rules.list.label' => __('Blocking rules'),
            'rules.loading' => __('Loading the rules'),
            'rules.retry' => __('Try again'),
            'rules.sub.failed' => __('Not available'),
            'rules.sub.loading' => __('Loading…'),
            'rules.sub.mixed' => __('%1 on, %2 off. Applied on every website.'),
            'rules.sub.none' => __('Nothing is held back.'),
            'rules.sub.on' => __('%1 on. Applied on every website.'),
            'rules.title' => __('Rules'),
        ];
    }

    /**
     * The rows of the list
     *
     * @return array<string, Phrase>
     */
    private function rows(): array
    {
        return [
            'rules.badge.placeholder' => __('Placeholder'),
            'rules.badge.stale' => __('No match in %1 days'),
            'rules.contributed.heldBack' => __('Held back until %1 is allowed.'),
            'rules.contributed.off' => __('Off.'),
            'rules.contributed.passedThrough' => __('Not held back here: its tags get the choice another way.'),
            'rules.contributed.stores' => __('Only for %1.'),
            'rules.hit.justNow' => __('Added just now'),
            'rules.hit.off' => __('Off.'),
            'rules.hit.offSeen' => __('Off. Seen on %1'),
            'rules.hit.reports' => __('Held back on %1 of reports in the last %2 days'),
            'rules.hit.visits' => __('Held back on %1 of visits in the last %2 days'),
            'rules.kind.embed' => __('Embed'),
            'rules.kind.inline' => __('Inline script'),
            'rules.kind.script' => __('Script'),
            'rules.row.waitsFor' => __('%1 waits for'),
            'rules.share.under' => __('under %1'),
            'rules.source.hand' => __('Added by hand on %1'),
            'rules.source.observed' => __('Added from Observed on %1'),
            'rules.source.setup' => __('Added in setup on %1'),
        ];
    }

    /**
     * The side column
     *
     * @return array<string, Phrase>
     */
    private function panels(): array
    {
        return [
            'rules.how.embed' => __('A held-back embed is replaced by a placeholder of the same size.'),
            'rules.how.script' => __(
                'A held-back script is written into the page inert and starts as soon as its category is allowed.'
            ),
            'rules.how.title' => __('How it works'),
            'rules.uncovered.add' => __('Add a rule for it'),
            'rules.uncovered.before.reports' => __('Sets %1 before a choice on %2 of reports.'),
            'rules.uncovered.before.visits' => __('Sets %1 before a choice on %2 of visits.'),
            'rules.uncovered.more.one' => __('%1 more'),
            'rules.uncovered.more.other' => __('%1 more'),
            'rules.uncovered.none' => __(
                'Nothing. In the last %1 days no script set an optional tracker before a choice.'
            ),
            'rules.uncovered.observed' => __('Open Observed'),
            'rules.uncovered.refused.reports' => __('Sets %1 after a refusal on %2 of reports.'),
            'rules.uncovered.refused.visits' => __('Sets %1 after a refusal on %2 of visits.'),
            'rules.uncovered.source' => __(
                'Taken from what browsers reported. The trackers themselves wait in Observed.'
            ),
            'rules.uncovered.title' => __('Without a rule'),
            'rules.uncovered.wait' => __('Not available until the rules load.'),
        ];
    }

    /**
     * The drawer
     *
     * @return array<string, Phrase>
     */
    private function drawer(): array
    {
        return [
            'rules.drawer.add' => __('Add a rule'),
            'rules.drawer.addSave' => __('Add rule'),
            'rules.drawer.address' => __('Address %1'),
            'rules.drawer.addressRequired' => __('Enter part of the address the script or embed is loaded from.'),
            'rules.drawer.addresses' => __('Address'),
            'rules.drawer.anotherAddress' => __('Another address'),
            'rules.drawer.anotherFragment' => __('Another piece of text'),
            'rules.drawer.cancel' => __('Cancel'),
            'rules.drawer.deleteAsk' => __(
                'Delete this rule? Whatever it holds back runs before a choice again from the next page view.'
            ),
            'rules.drawer.deleteConfirm' => __('Delete'),
            'rules.drawer.deleteKeep' => __('Keep it'),
            'rules.drawer.deleteLink' => __('Delete rule'),
            'rules.drawer.deleting' => __('Deleting…'),
            'rules.drawer.edit' => __('Edit rule'),
            'rules.drawer.failed' => __('The rule could not be saved. The list shows what is stored.'),
            'rules.drawer.fragment' => __('Text %1'),
            'rules.drawer.fragmentRequired' => __('Enter a piece of text the script contains.'),
            'rules.drawer.fragments' => __('Text the script contains'),
            'rules.drawer.fromHost' => __('For %1, which sets trackers without a rule'),
            'rules.drawer.help.embed' => __(
                'The host the embed is loaded from, such as video.example.net, with the start of a path after it if '
                . 'you want (video.example.net/embed). A host matches exactly; start it with *. to take its '
                . 'subdomains too (*.example.net).'
            ),
            'rules.drawer.help.inline' => __(
                'A piece of text, 4 to 256 characters, that the script\'s own code contains.'
            ),
            'rules.drawer.help.script' => __(
                'The host the script is loaded from, such as static.example.net, with the start of a path after it '
                . 'if you want (static.example.net/js). A host matches exactly; start it with *. to take its '
                . 'subdomains too (*.example.net).'
            ),
            'rules.drawer.kind' => __('Kind'),
            'rules.drawer.kindLocked' => __('The kind is chosen when a rule is added.'),
            'rules.drawer.morePages.one' => __('%2 and %1 more page'),
            'rules.drawer.morePages.other' => __('%2 and %1 more pages'),
            'rules.drawer.name' => __('Name'),
            'rules.drawer.pages.one' => __('%1 page'),
            'rules.drawer.pages.other' => __('%1 pages'),
            'rules.drawer.placeholder' => __('Show a placeholder in its place'),
            'rules.drawer.placeholderTitle' => __('What it is'),
            'rules.drawer.preview.allow' => __('Allow %1 cookies'),
            'rules.drawer.preview.fallback' => __('Embedded content'),
            'rules.drawer.preview.label' => __('Placeholder preview'),
            'rules.drawer.preview.settings' => __('Cookie settings'),
            'rules.drawer.preview.text' => __(
                'To see it, allow %1 cookies. Its provider may then set cookies and receive data about your visit.'
            ),
            'rules.drawer.removeAddress' => __('Remove address %1'),
            'rules.drawer.removeFragment' => __('Remove text %1'),
            'rules.drawer.save' => __('Save'),
            'rules.drawer.saving' => __('Saving…'),
            'rules.drawer.seen' => __('What it held back in the last %1 days'),
            'rules.drawer.stale' => __(
                'Nothing on the storefront matched this rule in %1 days. The script may have been removed, or it is '
                . 'loaded from another address now.'
            ),
            'rules.drawer.staleReplaced' => __(
                'Nothing on the storefront matched this rule in %1 days. The script may have been removed, or it is '
                . 'loaded from another address now: %2 sets trackers without a rule.'
            ),
            'rules.drawer.waitsFor' => __('Waits for'),
        ];
    }

    /**
     * What a save or a delete says it came to
     *
     * @return array<string, Phrase>
     */
    private function outcomes(): array
    {
        return [
            'rules.done.added' => __('%1 was added. From the next page view, whatever loads from %2 waits for %3.'),
            'rules.done.deleted' => __('%1 was deleted.'),
            'rules.done.saved' => __('%1 was saved. From the next page view, whatever loads from %2 waits for %3.'),
            'rules.done.savedInline' => __(
                '%1 was saved. From the next page view, any inline script that contains %2 waits for %3.'
            ),
        ];
    }
}
