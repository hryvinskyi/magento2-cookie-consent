/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

/**
 * The strip under the page's bar: what the last change of a tracker came to, and, while trackers changed since the
 * revision visitors last agreed to, how many — added, edited and removed — with *Show them*, which opens the tab on
 * what changed, and *Ask everyone again*.
 *
 * Asking every visitor again waits for one confirmation that says what it does; the revision the header shows follows
 * the answer. Trackers never raise the revision by themselves: a visitor who already chose is asked about a new
 * tracker only after this.
 */
import type { JSX } from 'preact';
import { Button, MessageStrip } from '@hryvinskyi/admin-ui';
import { usePage } from '../../../shared/ui/page-context.tsx';
import type { DeclarationFrame } from '../../ui/DeclarationPage.tsx';
import { useTrackers } from '../application/use-trackers.ts';
import { partsOf, totalOf, type ChangeKind } from '../domain/change-strip.ts';
import type { TrackerChanges } from '../domain/tracker-model.ts';
import type { TrackersEnv } from './tracker-env.ts';
import { OUTCOME_TONES, outcomeText } from './tracker-words.ts';

const PART_PHRASES = {
    added: 'declaration.trackers.strip.added',
    edited: 'declaration.trackers.strip.edited',
    removed: 'declaration.trackers.strip.removed',
} as const satisfies Record<ChangeKind, string>;

export interface ChangeStripProps {
    readonly env: TrackersEnv;
    readonly frame: DeclarationFrame;
}

function Changes({ changes, env, frame }: { readonly changes: TrackerChanges; readonly env: TrackersEnv; readonly frame: DeclarationFrame }): JSX.Element {
    const { translator } = usePage();
    const { t, tn, list } = translator;
    const { store } = env;
    const state = useTrackers(store);
    const total = totalOf(changes);
    const parts = partsOf(changes).map((part) => tn(PART_PHRASES[part.kind], part.count));
    const raising = state.raise === 'raising';
    const confirm = (): void => {
        void store.raise(frame.revision.current).then((revision) => {
            if (revision !== null) {
                frame.revisionChanged(revision);
            }
        });
    };
    if (state.raise === 'idle') {
        return (
            <MessageStrip tone="info" action={{ label: t('declaration.trackers.strip.askAgain'), onClick: store.askRaise }}>
                <strong>{tn('declaration.trackers.strip.head', total, changes.revision)}</strong>{' '}
                {tn('declaration.trackers.strip.text', total, list(parts))}{' '}
                <Button
                    variant="link"
                    onClick={() => {
                        frame.showTrackers(null);
                        store.showFilter('changed');
                    }}
                >
                    {t('declaration.trackers.strip.show')}
                </Button>
            </MessageStrip>
        );
    }
    return (
        <MessageStrip
            tone="warning"
            role="alert"
            action={{
                label: raising ? t('declaration.trackers.raise.busy') : t('declaration.trackers.strip.askAgain'),
                onClick: confirm,
                busy: raising,
            }}
        >
            {t('declaration.trackers.raise.confirm')}{' '}
            <Button variant="link" onClick={store.cancelRaise}>{t('declaration.trackers.raise.cancel')}</Button>
        </MessageStrip>
    );
}

export function ChangeStrip({ env, frame }: ChangeStripProps): JSX.Element {
    const { t } = usePage().translator;
    const state = useTrackers(env.store);
    const outcome = state.outcome;
    const changes = state.listing.kind === 'loaded' ? state.listing.value.changes : null;
    return (
        <>
            {outcome === null ? null : (
                <MessageStrip
                    tone={OUTCOME_TONES[outcome.kind]}
                    role={OUTCOME_TONES[outcome.kind] === 'success' ? 'status' : 'alert'}
                    action={{ label: t('declaration.trackers.dismiss'), onClick: env.store.dismiss }}
                >
                    {outcomeText(outcome, t)}
                </MessageStrip>
            )}
            {changes === null || totalOf(changes) === 0 ? null : <Changes changes={changes} env={env} frame={frame} />}
        </>
    );
}
