/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

/**
 * The check visits the storefront as it is stored, so the changes still in the draft are not part of it. This notice
 * counts them and helps the person save them first:
 *
 * - "Save them now" saves the whole draft from here. The wizard's save cannot leave the banner's switch out, so the
 *   button is offered only while saving would not switch the banner on; while it would, the notice sends the person
 *   to the review to save with "Keep the banner off" first.
 * - While a step holds the save back, the notice says so and leads to the review, which names the step.
 * - After a save started here, the notice says how it went until the next change.
 *
 * The banner's own row does not count: it is saved last, whatever the check found.
 */
import type { JSX } from 'preact';
import { useState } from 'preact/hooks';
import {
    Notice,
    reviewRows,
    useDraftItem,
    useSave,
    useStepNavigation,
    useT,
    useWizard,
} from '@hryvinskyi/admin-setup-wizard';
import { switchesOn } from '../../domain/live-switch.ts';
import { LIVE_ITEM } from '../../items/live.ts';
import type { ConsentPlugin } from '../shared/plugin.ts';

export function UnsavedNotice({ plugin }: { readonly plugin: ConsentPlugin }): JSX.Element | null {
    const { state } = useWizard();
    const live = useDraftItem(plugin.live);
    const save = useSave();
    const navigation = useStepNavigation();
    const { t, tn } = useT();
    const [asked, setAsked] = useState(false);
    const count = reviewRows(state.draft).filter((row) => !(row.kind === 'item' && row.item === LIVE_ITEM)).length;
    const status = save.status.status;
    const review = navigation.steps[navigation.steps.length - 1];
    const toReview = review === undefined
        ? undefined
        : { label: t('cookie_consent.check.unsaved.to_review'), onClick: () => navigation.visit(review.step.id) };

    if (asked && status === 'failed') {
        return <Notice tone="error" action={toReview}>{t('cookie_consent.check.unsaved.failed')}</Notice>;
    }
    if (count === 0) {
        return asked && status === 'saved'
            ? <Notice tone="success" role="status">{t('cookie_consent.check.unsaved.saved')}</Notice>
            : null;
    }
    const unsaved = tn('cookie_consent.check.unsaved', count);
    if (switchesOn(live.state)) {
        return (
            <Notice tone="warning" action={toReview}>
                {unsaved} {t('cookie_consent.check.unsaved.switch_on_first')}
            </Notice>
        );
    }
    if (save.blockers.length > 0) {
        return (
            <Notice tone="warning" action={toReview}>
                {unsaved} {t('cookie_consent.check.unsaved.blocked')}
            </Notice>
        );
    }
    const saving = status === 'saving';
    return (
        <Notice
            tone="warning"
            action={{
                label: t(saving ? 'cookie_consent.check.unsaved.saving' : 'cookie_consent.check.unsaved.save'),
                busy: saving,
                onClick: () => {
                    setAsked(true);
                    save.save();
                },
            }}
        >
            {unsaved}
        </Notice>
    );
}
