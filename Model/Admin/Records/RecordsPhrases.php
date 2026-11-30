<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Admin\Records;

use Hryvinskyi\CookieConsent\ViewModel\Admin\PagePhrasesInterface;
use Magento\Framework\Phrase;

/**
 * The Records island's wording, translated when read
 *
 * Exactly the keys the island asks for. A text that depends on a count has a key per plural form (`.one`, `.other`);
 * a translation adds the forms its language needs. `%1` … `%n` are filled by the island. Nothing here states how
 * long records are kept or what they hold: the island words that from the settings.
 */
class RecordsPhrases implements PagePhrasesInterface
{
    /**
     * @inheritDoc
     */
    public function getPhrases(): array
    {
        $phrases = [
            'page.failure.expired' => __('Your admin session has ended. Reload the page and sign in again.'),
            'page.failure.forbidden' => __('Your role does not allow this.'),
            'records.allowed.everything' => __('Everything'),
            'records.allowed.necessaryOnly' => __('Necessary only'),
            'records.askAgain.at' => __('On %1, or when the revision is raised'),
            'records.askAgain.next_visit' => __('On the next visit'),
            'records.askAgain.unknown' => __('Not known: the snapshot of this record is gone'),
            'records.askAgain.while_signal' => __('Not asked while the browser sends the signal'),
            'records.card.label' => __('Consent records'),
            'records.category.allowed' => __('Allowed'),
            'records.category.alwaysOn' => __('Always on'),
            'records.category.none' => __('The snapshot of this record is gone, so its categories cannot be shown.'),
            'records.category.notAllowed' => __('Not allowed'),
            'records.count.capped' => __('more than %1 records'),
            'records.count.one' => __('%1 record'),
            'records.count.other' => __('%1 records'),
            'records.delete.ask.one' => __(
                'Delete the history of this ID? %1 record goes: this one, the only record of its history.'
            ),
            'records.delete.ask.other' => __(
                'Delete the whole history of this ID? %1 records go: this one and every earlier and later record '
                . 'of its history.'
            ),
            'records.delete.cancel' => __('Keep it'),
            'records.delete.confirm.one' => __('Delete %1 record'),
            'records.delete.confirm.other' => __('Delete %1 records'),
            'records.delete.done.one' => __('%1 record deleted'),
            'records.delete.done.other' => __('%1 records deleted'),
            'records.delete.failed' => __('The history could not be deleted. Nothing was deleted; try again.'),
            'records.delete.keeps' => __(
                'The consent in the visitor’s browser and the statistics do not change. A later choice from that '
                . 'browser starts a new history.'
            ),
            'records.delete.link' => __('Delete history'),
            'records.delete.tooLong' => __('This history is too long to delete here.'),
            'records.deleted.on' => __('On %1'),
            'records.drawer.copied' => __('Copied'),
            'records.drawer.copy' => __('Copy ID'),
            'records.drawer.copyFailed' => __('The browser did not allow copying'),
            'records.drawer.eyebrow' => __('Consent record'),
            'records.drawer.failed' => __('The record could not be loaded.'),
            'records.drawer.loading' => __('Loading the record…'),
            'records.empty.textLive' => __(
                'A record is written each time a visitor chooses, changes or withdraws consent, and each time a '
                . 'privacy signal is applied.'
            ),
            'records.empty.textOff' => __(
                'A record is written each time a visitor chooses, changes or withdraws consent, and each time a '
                . 'privacy signal is applied. The banner is off, so there is nothing to record.'
            ),
            'records.empty.title' => __('No records yet'),
            'records.export.busyButton' => __('Preparing…'),
            'records.export.button' => __('Export CSV'),
            'records.export.cancel' => __('Cancel'),
            'records.export.download' => __('Download'),
            'records.export.failed' => __('The export failed. No file was kept.'),
            'records.export.preparing.one' => __(
                'Preparing %1 record. You can leave this page; the file will wait here.'
            ),
            'records.export.preparing.other' => __(
                'Preparing %1 records. You can leave this page; the file will wait here.'
            ),
            'records.export.preparingCapped' => __(
                'Preparing more than %1 records. You can leave this page; the file will wait here.'
            ),
            'records.export.progress' => __('Export progress'),
            'records.export.progressText' => __('%1 of %2 records'),
            'records.export.ready.one' => __(
                '%2 is ready: %1 record, one row per record. The link works until %3.'
            ),
            'records.export.ready.other' => __(
                '%2 is ready: %1 records, one row per record. The link works until %3.'
            ),
            'records.export.startFailed' => __('The export could not be started.'),
            'records.fact.askAgain' => __('Asked again'),
            'records.fact.deleted' => __('Record deleted'),
            'records.fact.noPage' => __('Not known'),
            'records.fact.page' => __('Page'),
            'records.fact.revision' => __('Revision'),
            'records.fact.revisionSince' => __('%1, in force since %2'),
            'records.fact.signalSource' => __('Browser signal (Global Privacy Control), no banner shown'),
            'records.fact.source' => __('Made in'),
            'records.fact.store' => __('Store view'),
            'records.fact.storeLocale' => __('%1 (%2)'),
            'records.failed.text' => __('New choices are still being recorded.'),
            'records.failed.title' => __('The records could not be loaded'),
            'records.filter.choice' => __('Choice'),
            'records.filter.choice.all' => __('All choices'),
            'records.filter.clear' => __('Clear filters'),
            'records.filter.period' => __('Period'),
            'records.filter.period.7d' => __('Last 7 days'),
            'records.filter.period.all' => __('All records'),
            'records.filter.period.today' => __('Today'),
            'records.filter.store' => __('Store view'),
            'records.filter.store.all' => __('All store views'),
            'records.filter.test' => __('Show test-mode records'),
            'records.find.button' => __('Find'),
            'records.find.clear' => __('Clear'),
            'records.find.example' => __('3f2b8a5e-9c1d-4e7a-b1f0-2d6c8e4a7b90'),
            'records.find.failed' => __('The record could not be looked up. Try again.'),
            'records.find.format' => __(
                'This is not a complete consent ID. It has 36 characters, like %1.'
            ),
            'records.find.help' => __(
                'A visitor finds the ID at the bottom of the cookie settings and on the declaration page.'
            ),
            'records.find.label' => __('Find a record by consent ID'),
            'records.find.notFound' => __(
                'No record has this ID. It may be older than %1, or the visitor cleared their cookies and now has '
                . 'a new ID.'
            ),
            'records.history.detail' => __('%1 · %2, revision %3'),
            'records.history.own' => __('%1: %2'),
            'records.history.title' => __('History of this ID'),
            'records.method.accept_all' => __('Accept all'),
            'records.method.custom' => __('Own choice'),
            'records.method.gpc' => __('Privacy signal'),
            'records.method.reject_all' => __('Reject all'),
            'records.method.withdraw' => __('Withdrawn'),
            'records.noMatch.text' => __('Try another store view or choice, or a longer period.'),
            'records.noMatch.title' => __('No record matches the filters'),
            'records.notice.address.anonymised' => __(
                'A record holds no name or e-mail address, and the IP address with its last part removed.'
            ),
            'records.notice.address.depends' => __(
                'A record holds no name or e-mail address; whether it holds the IP address with its last part '
                . 'removed depends on the store view.'
            ),
            'records.notice.address.nothing' => __('A record holds no name, e-mail address or IP address.'),
            'records.notice.consentId' => __(
                'The consent ID is a random number stored in the visitor’s browser.'
            ),
            'records.notice.kept' => __('Records are kept for %1 and then deleted.'),
            'records.notice.rules' => __('Change in Rules'),
            'records.notice.userAgent' => __('It keeps the browser’s user agent.'),
            'records.pdf' => __('Download as PDF'),
            'records.pdf.note' => __('One page with everything above, to hand to a visitor or an authority.'),
            'records.retention.days.one' => __('%1 day'),
            'records.retention.days.other' => __('%1 days'),
            'records.retry' => __('Try again'),
            'records.shown.buttons' => __('Buttons: %1.'),
            'records.shown.categories.one' => __('%1 category'),
            'records.shown.categories.other' => __('%1 categories'),
            'records.shown.declaration' => __('The declaration listed %1 in %2.'),
            'records.shown.noWording' => __(
                'The snapshot of this record was stored before the banner’s wording was kept, so it cannot be shown.'
            ),
            'records.shown.revision' => __('Revision %1'),
            'records.shown.signal' => __('No banner. A notice instead:'),
            'records.shown.signalChange' => __('Change'),
            'records.shown.signalOk' => __('OK'),
            'records.shown.title' => __('What the visitor was shown'),
            'records.shown.trackers.one' => __('%1 tracker'),
            'records.shown.trackers.other' => __('%1 trackers'),
            'records.source.api' => __('Page script'),
            'records.source.banner' => __('Banner'),
            'records.source.declaration' => __('Declaration page'),
            'records.source.embed' => __('Embed placeholder'),
            'records.source.preferences' => __('Cookie settings'),
            'records.source.signal' => __('Browser signal'),
            'records.source.unknown' => __('Unknown'),
            'records.store.unknown' => __('Store view %1'),
            'records.table.allowed' => __('Allowed'),
            'records.table.choice' => __('Choice'),
            'records.table.id' => __('Consent ID'),
            'records.table.label' => __('Consent records'),
            'records.table.revision' => __('Revision'),
            'records.table.rowName' => __('Record %1'),
            'records.table.source' => __('Made in'),
            'records.table.store' => __('Store view'),
            'records.table.time' => __('Date and time'),
            'records.test.badge' => __('Test'),
            'records.test.line' => __('Made in test mode: not counted in statistics'),
            'records.time.offset' => __('UTC%1'),
            'records.time.withOffset' => __('%1 (%2)'),
            'records.when.applied' => __('Applied on %1'),
            'records.when.chosen' => __('Chosen on %1'),
            'records.when.withdrawn' => __('Withdrawn on %1'),
            'records.where.api' => __('By a page script on %1'),
            'records.where.banner' => __('In the banner on %1'),
            'records.where.declaration' => __('On the declaration page, %1'),
            'records.where.embed' => __('In an embed placeholder on %1'),
            'records.where.preferences' => __('In the cookie settings on %1'),
            'records.where.signal' => __('Applied from the browser’s signal on %1'),
            'records.where.unknown' => __('On %1'),
            'records.whereNoPage.api' => __('By a page script'),
            'records.whereNoPage.banner' => __('In the banner'),
            'records.whereNoPage.declaration' => __('On the declaration page'),
            'records.whereNoPage.embed' => __('In an embed placeholder'),
            'records.whereNoPage.preferences' => __('In the cookie settings'),
            'records.whereNoPage.signal' => __('Applied from the browser’s signal'),
            'records.whereNoPage.unknown' => __('Where it was made is not known'),
        ];

        return array_map(static fn (Phrase $phrase): string => $phrase->render(), $phrases);
    }
}
