<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Admin\Overview;

use Hryvinskyi\CookieConsent\ViewModel\Admin\PagePhrasesInterface;
use Magento\Framework\Phrase;

/**
 * The Overview island's wording, translated when read
 *
 * Exactly the keys the island asks for. A text that depends on a count has a key per plural form (`.one`, `.other`);
 * a translation adds the forms its language needs. `%1` … `%n` are filled by the island.
 */
class OverviewPhrases implements PagePhrasesInterface
{
    /**
     * @inheritDoc
     */
    public function getPhrases(): array
    {
        $phrases = [
            'overview.attention.nothing' => __(
                'Nothing. Every observed tracker is declared, every language has its texts and the last '
                . 'storefront check passed.'
            ),
            'overview.attention.title' => __('Needs attention'),
            'overview.basis.countVisits' => __('Count visits'),
            'overview.basis.countedSince' => __(
                'Visits are counted since %1, so the shares of this period are of the decisions made.'
            ),
            'overview.basis.notCounted' => __('Visits are not counted, so the shares are of the decisions made.'),
            'overview.categories.base.one' => __('Of the %1 decision with a choice'),
            'overview.categories.base.other' => __('Of the %1 decisions with a choice'),
            'overview.categories.title' => __('Allowed by category'),
            'overview.chart.barDecisions' => __('%1 · %2 decisions · %3 accepted all'),
            'overview.chart.barVisits' => __('%1 · %2 asked · %3 accepted all'),
            'overview.chart.day' => __('Per day'),
            'overview.chart.dayColumn' => __('Day'),
            'overview.chart.heightDecisions' => __('Bar height: decisions'),
            'overview.chart.heightVisits' => __('Bar height: visits asked'),
            'overview.chart.summary.decisions.day' => __('Decisions per day in %1, split by choice'),
            'overview.chart.summary.decisions.week' => __('Decisions per week in %1, split by choice'),
            'overview.chart.summary.visits.day' => __('Visits asked per day in %1, split by choice'),
            'overview.chart.summary.visits.week' => __('Visits asked per week in %1, split by choice'),
            'overview.chart.week' => __('Per week'),
            'overview.chart.weekColumn' => __('Week'),
            'overview.choices.asked.one' => __('%1 visit was asked in %2'),
            'overview.choices.asked.other' => __('%1 visits were asked in %2'),
            'overview.choices.bannerOff' => __('The banner is off'),
            'overview.choices.collectingText' => __(
                'Choices appear here as visitors make them. Test mode is not counted.'
            ),
            'overview.choices.collectingTitle' => __('Collecting the first numbers'),
            'overview.choices.decided.one' => __('%1 decision in %2'),
            'overview.choices.decided.other' => __('%1 decisions in %2'),
            'overview.choices.failedText' => __('The banner and the consent records are not affected.'),
            'overview.choices.failedTitle' => __('The numbers could not be loaded'),
            'overview.choices.loading' => __('Loading…'),
            'overview.choices.noneText' => __(
                'Numbers appear once the banner is shown to visitors. Test mode is not counted.'
            ),
            'overview.choices.noneTitle' => __('No choices yet'),
            'overview.choices.nothingYet' => __('Nothing to show yet'),
            'overview.choices.partShare' => __('%1 %2'),
            'overview.choices.period' => __('Period'),
            'overview.choices.title' => __('Choices'),
            'overview.choices.unavailable' => __('Not available'),
            'overview.count.decisions.one' => __('%1 decision'),
            'overview.count.decisions.other' => __('%1 decisions'),
            'overview.count.visits.one' => __('%1 visit'),
            'overview.count.visits.other' => __('%1 visits'),
            'overview.part.acceptAll' => __('Accept all'),
            'overview.part.custom' => __('Own choice'),
            'overview.part.noChoice' => __('No choice'),
            'overview.part.rejectAll' => __('Reject all'),
            'overview.period.30' => __('30 days'),
            'overview.period.7' => __('7 days'),
            'overview.period.90' => __('90 days'),
            'overview.periodIn.30' => __('the last 30 days'),
            'overview.periodIn.7' => __('the last 7 days'),
            'overview.periodIn.90' => __('the last 90 days'),
            'overview.privacy.text' => __(
                'These browsers sent Global Privacy Control. They were not asked: “Reject all” was applied and '
                . 'recorded.'
            ),
            'overview.privacy.title' => __('Privacy signal'),
            'overview.privacy.visits.one' => __('%1 visit in %2'),
            'overview.privacy.visits.other' => __('%1 visits in %2'),
            'overview.retry' => __('Try again'),
            'overview.setup.start' => __('Start setup'),
            'overview.setup.step.banner' => __('Banner'),
            'overview.setup.step.blocking' => __('Blocking'),
            'overview.setup.step.categories' => __('Categories'),
            'overview.setup.step.check' => __('Check'),
            'overview.setup.step.review' => __('Review'),
            'overview.setup.step.rules' => __('Rules'),
            'overview.setup.step.scope' => __('Scope'),
            'overview.setup.step.texts' => __('Texts'),
            'overview.setup.step.trackers' => __('Trackers'),
            'overview.setup.steps' => __('Setup steps'),
            'overview.setup.text' => __(
                'Setup takes nine short steps. Nothing changes on the storefront until you switch the banner on '
                . 'in the last one.'
            ),
            'overview.setup.title' => __('Cookie consent is not set up'),
            'overview.severity.error' => __('Error'),
            'overview.severity.info' => __('Note'),
            'overview.severity.warning' => __('Warning'),
            'overview.status.asked.one' => __('Visitors on %1 store view are asked.'),
            'overview.status.asked.other' => __('Visitors on %1 store views are asked.'),
            'overview.status.failed' => __('The status could not be loaded.'),
            'overview.status.live' => __('Live'),
            'overview.status.notAsked' => __('Visitors are not asked.'),
            'overview.status.off' => __('Off'),
            'overview.status.openSetup' => __('Open setup'),
            'overview.status.setupFinished' => __('Setup was finished on %1.'),
            'overview.status.switchOn' => __('Switch on'),
            'overview.status.switchedOn' => __('Switched on %1.'),
            'overview.status.switchedOnToday' => __('Switched on today at %1.'),
            'overview.status.title' => __('Status'),
            'overview.store.all' => __('All store views'),
            'overview.store.allLine' => __('Numbers for every store view together.'),
            'overview.store.label' => __('Store view'),
            'overview.store.oneLine' => __('Numbers for %1 only (%2 · %3).'),
            'overview.table.asked' => __('Asked'),
            'overview.table.decisions' => __('Decisions'),
            'overview.table.label' => __('Choices by store view'),
            'overview.table.ofDecisions' => __('%1 of decisions'),
            'overview.table.ofVisits' => __('%1 of visits'),
            'overview.table.privacy' => __('Privacy signal'),
            'overview.table.store' => __('Store view'),
            'overview.table.storeSub' => __('%1 · %2'),
            'overview.table.subDecisions' => __('Share of the decisions with a choice.'),
            'overview.table.subVisits' => __('Share of the visits that were asked.'),
            'overview.table.title' => __('By store view'),
            'overview.table.unknownStore' => __('Store view %1'),
            'page.failure.expired' => __('Your admin session has ended. Reload the page and sign in again.'),
            'page.failure.forbidden' => __('Your role does not allow this.'),
        ];

        return array_map(static fn (Phrase $phrase): string => $phrase->render(), $phrases);
    }
}
