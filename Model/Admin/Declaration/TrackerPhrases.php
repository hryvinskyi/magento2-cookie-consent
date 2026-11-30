<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Admin\Declaration;

use Hryvinskyi\CookieConsent\ViewModel\Admin\PagePhrasesInterface;
use Magento\Framework\Phrase;

/**
 * The wording of the Declaration's Trackers tab and its change strip, translated when read
 *
 * Exactly the keys the tab asks for: its own, one per reason a tracker write can be refused for
 * (`declaration.trackers.refused.<reason>`) and one per reason a name is outside the grammar
 * (`declaration.trackers.pattern.<reason>`). A text that depends on a count has a key per plural form (`.one`,
 * `.other`); a translation adds the forms its language needs. `%1` … `%n` are filled by the island. Nothing here
 * names a helper of the texts: whatever words the drawer shows for one come from the helper itself.
 */
class TrackerPhrases implements PagePhrasesInterface
{
    /**
     * @param TrackerRefusalPhrases $refusals
     */
    public function __construct(private readonly TrackerRefusalPhrases $refusals)
    {
    }

    /**
     * @inheritDoc
     */
    public function getPhrases(): array
    {
        $phrases = $this->tab() + $this->strip() + $this->drawer() + $this->outcomes();
        foreach ($this->refusals->phrases() as $reason => $phrase) {
            $phrases[TrackerRefusalPhrases::KEY_PREFIX . $reason] = $phrase;
        }
        foreach ($this->refusals->patternPhrases() as $reason => $phrase) {
            $phrases[TrackerRefusalPhrases::PATTERN_KEY_PREFIX . $reason] = $phrase;
        }
        ksort($phrases, SORT_STRING);

        return array_map(static fn (Phrase $phrase): string => $phrase->render(), $phrases);
    }

    /**
     * The words of the table, its chips and its states
     *
     * @return array<string, Phrase>
     */
    private function tab(): array
    {
        return [
            'declaration.trackers.add' => __('Add tracker'),
            'declaration.trackers.category' => __('Category: %1'),
            'declaration.trackers.change.added' => __('New'),
            'declaration.trackers.change.edited' => __('Edited'),
            'declaration.trackers.chips.all' => __('All'),
            'declaration.trackers.chips.changed' => __('Changed'),
            'declaration.trackers.chips.label' => __('Filter the trackers'),
            'declaration.trackers.chips.text' => __('Needs text'),
            'declaration.trackers.col.keptFor' => __('Kept for'),
            'declaration.trackers.col.kind' => __('Kind'),
            'declaration.trackers.col.name' => __('Name'),
            'declaration.trackers.col.provider' => __('Provider'),
            'declaration.trackers.col.purpose' => __('Purpose'),
            'declaration.trackers.count.one' => __('%1 tracker'),
            'declaration.trackers.count.other' => __('%1 trackers'),
            'declaration.trackers.empty.text' => __(
                'Add the cookies and storage keys your shop sets, so visitors can read what each one is for.'
            ),
            'declaration.trackers.empty.title' => __('No trackers are declared yet'),
            'declaration.trackers.failed.text' => __('The storefront keeps showing the last saved version.'),
            'declaration.trackers.failed.title' => __('The trackers could not be loaded'),
            'declaration.trackers.keptFor.days.one' => __('%1 day'),
            'declaration.trackers.keptFor.days.other' => __('%1 days'),
            'declaration.trackers.keptFor.months.one' => __('%1 month'),
            'declaration.trackers.keptFor.months.other' => __('%1 months'),
            'declaration.trackers.kind.cookie' => __('Cookie'),
            'declaration.trackers.kind.indexed_db' => __('IndexedDB'),
            'declaration.trackers.kind.local_storage' => __('Local storage'),
            'declaration.trackers.kind.pixel' => __('Pixel'),
            'declaration.trackers.kind.session_storage' => __('Session storage'),
            'declaration.trackers.noMatch.action' => __('Show all trackers'),
            'declaration.trackers.noMatch.title' => __('No tracker matches'),
            'declaration.trackers.retry' => __('Try again'),
            'declaration.trackers.search.label' => __('Search trackers'),
            'declaration.trackers.search.placeholder' => __('Search name, provider or purpose'),
            'declaration.trackers.source.builtIn' => __('Built in'),
            'declaration.trackers.source.hand' => __('Added by hand'),
            'declaration.trackers.source.known' => __('Recognised'),
            'declaration.trackers.source.observed' => __('From Observed, %1'),
            'declaration.trackers.status.alwaysOn' => __('Always on'),
            'declaration.trackers.status.notOffered' => __('Not offered'),
            'declaration.trackers.status.offered' => __('Offered to visitors'),
            'declaration.trackers.table.label' => __('Trackers'),
            'declaration.trackers.untitled' => __('Untitled'),
            'declaration.trackers.warn.noPurpose' => __('No purpose yet'),
            'declaration.trackers.warn.showsDefault' => __('Shows the %1 text'),
        ];
    }

    /**
     * The words of the strip about what changed and of asking every visitor again
     *
     * @return array<string, Phrase>
     */
    private function strip(): array
    {
        return [
            'declaration.trackers.raise.busy' => __('Asking…'),
            'declaration.trackers.raise.cancel' => __('Cancel'),
            'declaration.trackers.raise.confirm' => __(
                'Ask every visitor again? Everyone who already chose sees the banner again and is asked about the '
                . 'declaration as it stands now.'
            ),
            'declaration.trackers.strip.added.one' => __('%1 tracker added'),
            'declaration.trackers.strip.added.other' => __('%1 trackers added'),
            'declaration.trackers.strip.askAgain' => __('Ask everyone again'),
            'declaration.trackers.strip.edited.one' => __('%1 tracker edited'),
            'declaration.trackers.strip.edited.other' => __('%1 trackers edited'),
            'declaration.trackers.strip.head.one' => __('%1 change since revision %2:'),
            'declaration.trackers.strip.head.other' => __('%1 changes since revision %2:'),
            'declaration.trackers.strip.removed.one' => __('%1 tracker removed'),
            'declaration.trackers.strip.removed.other' => __('%1 trackers removed'),
            'declaration.trackers.strip.show' => __('Show them'),
            'declaration.trackers.strip.text.one' => __(
                '%2. Visitors who already chose are not asked about it until you raise the revision.'
            ),
            'declaration.trackers.strip.text.other' => __(
                '%2. Visitors who already chose are not asked about them until you raise the revision.'
            ),
        ];
    }

    /**
     * The words of the drawer
     *
     * @return array<string, Phrase>
     */
    private function drawer(): array
    {
        return [
            'declaration.trackers.drawer.add' => __('Add a tracker'),
            'declaration.trackers.drawer.builtIn' => __(
                'The shop itself needs this to work. Everything but the purpose is fixed.'
            ),
            'declaration.trackers.drawer.builtInLifetime' => __(
                'The shop itself needs this to work. Everything but the purpose is fixed, and “Kept for” follows how '
                . 'long a choice lasts.'
            ),
            'declaration.trackers.drawer.cancel' => __('Cancel'),
            'declaration.trackers.drawer.category' => __('Category'),
            'declaration.trackers.drawer.categoryChoose' => __('Choose…'),
            'declaration.trackers.drawer.edit' => __('Edit tracker'),
            'declaration.trackers.drawer.keep' => __('Keep it'),
            'declaration.trackers.drawer.keptFor' => __('Kept for'),
            'declaration.trackers.drawer.keptForPlaceholder' => __('1 year'),
            'declaration.trackers.drawer.kind' => __('Kind'),
            'declaration.trackers.drawer.kindFixed' => __('The kind is fixed once the tracker is saved.'),
            'declaration.trackers.drawer.name' => __('Name'),
            'declaration.trackers.drawer.nameHelp' => __(
                'The cookie or storage key. Use * for a part that changes, as in _ga_*.'
            ),
            'declaration.trackers.drawer.namePlaceholder' => __('_ga_*'),
            'declaration.trackers.drawer.noReference' => __('No purpose yet.'),
            'declaration.trackers.drawer.provider' => __('Provider'),
            'declaration.trackers.drawer.providerPlaceholder' => __('Who sets it'),
            'declaration.trackers.drawer.providerUrl' => __('Provider’s privacy page'),
            'declaration.trackers.drawer.providerUrlHelp' => __(
                'The declaration links to it. Leave it empty for none.'
            ),
            'declaration.trackers.drawer.providerUrlPlaceholder' => __('https://…'),
            'declaration.trackers.drawer.purpose' => __('Purpose'),
            'declaration.trackers.drawer.purposePlaceholder' => __(
                'What it is for, in words a visitor understands'
            ),
            'declaration.trackers.drawer.reference' => __('%1 text:'),
            'declaration.trackers.drawer.remove' => __('Remove from the declaration'),
            'declaration.trackers.drawer.removeConfirm' => __(
                'Remove %1 from the declaration? If the shop still sets it, it comes back under Observed.'
            ),
            'declaration.trackers.drawer.removeIt' => __('Remove'),
            'declaration.trackers.drawer.save.add' => __('Add to the declaration'),
            'declaration.trackers.drawer.save.edit' => __('Save'),
            'declaration.trackers.drawer.saving' => __('Saving…'),
            'declaration.trackers.drawer.since.added' => __('%1 · added since revision %2'),
            'declaration.trackers.drawer.since.edited' => __('%1 · edited since revision %2'),
            'declaration.trackers.drawer.storeEmpty' => __('Empty: %1 shows the %2 text.'),
            'declaration.trackers.error.categoryRequired' => __('Choose a category.'),
            'declaration.trackers.error.patternRequired' => __('Enter the name of the cookie or storage key.'),
            'declaration.trackers.error.patternTaken' => __(
                'The declaration already lists a tracker of this kind with this name.'
            ),
            'declaration.trackers.help.failed' => __('The request could not be sent. Try again.'),
            'declaration.trackers.help.unanswered' => __('No text came back. Try again, or write it yourself.'),
        ];
    }

    /**
     * The words of what a change came to
     *
     * @return array<string, Phrase>
     */
    private function outcomes(): array
    {
        return [
            'declaration.trackers.dismiss' => __('Dismiss'),
            'declaration.trackers.done.added' => __(
                '“%1” was added to the declaration. The storefront shows it at once.'
            ),
            'declaration.trackers.done.raised' => __('Every visitor is asked again under revision %1.'),
            'declaration.trackers.done.removed' => __('“%1” was removed from the declaration.'),
            'declaration.trackers.done.saved' => __('“%1” was saved. The storefront shows it at once.'),
            'declaration.trackers.failed.raise' => __('Visitors could not be asked again. Try again.'),
            'declaration.trackers.failed.write' => __('The change could not be saved. The list shows what is stored.'),
        ];
    }
}
