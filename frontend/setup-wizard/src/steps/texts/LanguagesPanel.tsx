/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

/**
 * The Languages panel beside the banner texts: one row per store view with its name (which selects it), its locale
 * and the language its visitors read the banner in. A store view shown texts in another language offers three ways
 * out: "Translate" (select it and give it texts of its own, starting from the ones it shows), "Keep <language>"
 * (accept them), and — when the shop offers help with texts — the help's own action, which translates every text of
 * the store view into the draft. Every word of that last action comes from the help's data section, and so does the
 * link a paused help offers to where it is switched back on.
 */
import type { JSX } from 'preact';
import { StatePill, type PillTone } from '@hryvinskyi/admin-ui';
import {
    Button,
    isWithinReach,
    lockAt,
    Notice,
    ownAt,
    Panel,
    parseScopeId,
    useEditLock,
    useScope,
    useT,
    useWizard,
    type ScopeId,
    type SettingKey,
    type Translator,
} from '@hryvinskyi/admin-setup-wizard';
import type { ScopeLocale, TextHelp } from '../../data/consent-data.ts';
import { languageStatus, type LanguageStatus, type LanguageStatusKind, type TextFacts } from '../../domain/language-status.ts';
import type { RunEnd, UnansweredReason } from '../../application/translate-texts.ts';
import { fillPlaceholders } from './presentation.ts';
import { KEEP_TEXTS, storeViewPlaces } from './texts-settings.ts';
import type { TranslationRunBinding } from './use-translation-run.ts';

interface StatusView {
    readonly tone: PillTone;
    readonly word: (status: LanguageStatus, t: Translator) => string;
}

const language = (status: LanguageStatus): string => ('language' in status ? status.language : '');

const STATUSES: { readonly [K in LanguageStatusKind]: StatusView } = {
    own: { tone: 'ok', word: (_status, t) => t.t('cookie_consent.texts.languages.own') },
    same: { tone: 'muted', word: (_status, t) => t.t('cookie_consent.texts.languages.same') },
    kept: { tone: 'muted', word: (status, t) => t.t('cookie_consent.texts.languages.kept', language(status)) },
    phrases: { tone: 'muted', word: (_status, t) => t.t('cookie_consent.texts.languages.phrases') },
    foreign: { tone: 'error', word: (status, t) => t.t('cookie_consent.texts.languages.foreign', language(status)) },
};

/** Why texts were not answered, worded once each, in the order they came. */
function reasonsOf(reasons: readonly UnansweredReason[], t: Translator): string {
    const worded = reasons.map((reason) => (reason.source === 'server'
        ? reason.text ?? t.t('frame.request.server')
        : t.t(`frame.request.${reason.failure}`)));
    return [...new Set(worded)].join(' ');
}

export interface LanguagesPanelProps {
    readonly facts: TextFacts;
    readonly locales: ReadonlyMap<ScopeId, ScopeLocale>;
    /** The Texts card's settings, which "Translate" gives the store view of its own. */
    readonly cardKeys: readonly SettingKey[];
    readonly textHelp: TextHelp;
    readonly run: TranslationRunBinding;
}

/** What the panel says about how a run ended: the help paused, or is not set up; nothing when it finished or stopped. */
const END_NOTICES: { readonly [K in RunEnd['kind']]: (end: Extract<RunEnd, { readonly kind: K }>, notSetUp: JSX.Element) => JSX.Element | null } = {
    finished: () => null,
    stopped: () => null,
    paused: (end) => <Notice tone="warning">{end.reason}</Notice>,
    not_configured: (_end, notSetUp) => notSetUp,
};

function endNotice<K extends RunEnd['kind']>(end: Extract<RunEnd, { readonly kind: K }>, notSetUp: JSX.Element): JSX.Element | null {
    const notice: (typeof END_NOTICES)[K] = END_NOTICES[end.kind];
    return notice(end, notSetUp);
}

function HelpState({ textHelp, run }: Pick<LanguagesPanelProps, 'textHelp' | 'run'>): JSX.Element | null {
    const t = useT();
    if (!textHelp.present) {
        return null;
    }
    const { presentation, availability } = textHelp;
    const notSetUp = (
        <Notice tone="info">
            {presentation.notSetUpText}
            {availability.setUp === null ? null : (
                <>
                    {' '}
                    <a href={availability.setUp.url}>{presentation.setUpLabel}</a>
                </>
            )}
        </Notice>
    );
    const state = run.run;
    if (state.status === 'running') {
        return (
            <div data-role="text-help-progress" role="status" style={{ display: 'flex', gap: '12px', alignItems: 'center' }}>
                <span>{fillPlaceholders(presentation.progressLabel, t.n(Math.min(state.done + 1, state.total)), t.n(state.total))}</span>
                <Button variant="tertiary" onClick={run.stop}>{t.t('cookie_consent.texts.help.stop')}</Button>
            </div>
        );
    }
    if (state.status === 'ended') {
        return (
            <div data-role="text-help-report">
                {endNotice(state.end, notSetUp)}
                {state.unanswered.length === 0 ? null : (
                    <Notice tone="warning">
                        {t.t('cookie_consent.texts.help.not_translated', reasonsOf(state.unanswered, t))}
                    </Notice>
                )}
            </div>
        );
    }
    if (availability.state === 'not_configured') {
        return notSetUp;
    }
    const { reason, link } = availability;
    return availability.state === 'paused' && (reason !== '' || link !== null)
        ? (
            <Notice tone="info">
                {reason}
                {link === null ? null : (
                    <>
                        {reason === '' ? null : ' '}
                        <a href={link.url}>{link.label}</a>
                    </>
                )}
            </Notice>
        )
        : null;
}

export function LanguagesPanel({ facts, locales, cardKeys, textHelp, run }: LanguagesPanelProps): JSX.Element {
    const { state, dispatch, view } = useWizard();
    const { scope, tree, select } = useScope();
    const locked = useEditLock();
    const t = useT();
    const offersHelp = textHelp.present && textHelp.availability.state === 'available';
    const running = run.run.status === 'running';

    const translate = (store: ScopeId): void => {
        cardKeys
            .filter((key) => isWithinReach(state.draft, store, key) && lockAt(state.draft, store, key) === undefined
                && ownAt(state.draft, store, key) === undefined)
            .forEach((key) => dispatch({ type: 'override', scope: store, key }));
        select(store);
    };
    const keep = (store: ScopeId): void => dispatch({ type: 'set', scope: store, key: KEEP_TEXTS, value: true });

    return (
        <Panel title={t.t('cookie_consent.texts.languages.title')} icon="language" live>
            <ul data-role="languages" style={{ listStyle: 'none', margin: 0, padding: 0 }}>
                {storeViewPlaces(view).map((place) => {
                    const store = parseScopeId(place.store);
                    if (store === null || !tree.has(store)) {
                        return null;
                    }
                    const status = languageStatus(place, facts);
                    const shown = STATUSES[status.kind];
                    const foreign = status.kind === 'foreign';
                    return (
                        <li
                            key={store}
                            data-store={store}
                            data-status={status.kind}
                            style={{
                                display: 'flex',
                                flexWrap: 'wrap',
                                alignItems: 'center',
                                gap: '6px 10px',
                                padding: '10px 0',
                                background: scope.id === store ? 'var(--hui-accent-bg)' : undefined,
                            }}
                        >
                            <Button variant="link" disabled={locked} onClick={() => select(store)}>{tree.get(store).name}</Button>
                            <span class="hui-muted">{locales.get(store)?.locale ?? ''}</span>
                            <span style={{ marginLeft: 'auto' }}><StatePill tone={shown.tone}>{shown.word(status, t)}</StatePill></span>
                            {foreign ? (
                                <span style={{ flexBasis: '100%', display: 'flex', gap: '16px', flexWrap: 'wrap' }}>
                                    <Button variant="link" disabled={locked || running} onClick={() => translate(store)}>
                                        {t.t('cookie_consent.texts.languages.translate')}
                                    </Button>
                                    <Button variant="link" disabled={locked || running} onClick={() => keep(store)}>
                                        {t.t('cookie_consent.texts.languages.keep', language(status))}
                                    </Button>
                                    {offersHelp && textHelp.present ? (
                                        <Button
                                            variant="link"
                                            disabled={locked || (running && !(run.run.status === 'running' && run.run.store === store))}
                                            busy={run.run.status === 'running' && run.run.store === store}
                                            onClick={() => run.start(store)}
                                        >
                                            {run.run.status === 'running' && run.run.store === store
                                                ? textHelp.presentation.busyLabel
                                                : textHelp.presentation.translateLabel}
                                        </Button>
                                    ) : null}
                                </span>
                            ) : null}
                        </li>
                    );
                })}
            </ul>
            <HelpState textHelp={textHelp} run={run} />
        </Panel>
    );
}
