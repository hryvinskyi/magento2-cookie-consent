/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

/**
 * The drawer a tracker opens in, or a new one is added in: the name (a pattern, `*` for a part that changes), the
 * kind (fixed once the tracker is saved), the category, who sets it and the page that explains it, and, under the
 * language of the scope shown, the purpose and how long it is kept. A store view shows the default text for reference
 * and says what an empty field shows.
 *
 * A built-in tracker keeps everything but its purpose; its drawer says so, and cannot remove it. A draft missing its
 * name or category is marked when *Add to the declaration* or *Save* is pressed, and not sent. What the server refuses
 * is said under the field it is about, or in the drawer. *Remove* asks once, and says the shop may bring it back under
 * Observed. Nothing a suggestion or translation puts in the fields is saved before *Save*.
 */
import type { JSX } from 'preact';
import { Button, Drawer, FieldRow, Notice, rowOpenerId, SelectInput, TextArea, TextInput, useKit } from '@hryvinskyi/admin-ui';
import { usePage } from '../../../shared/ui/page-context.tsx';
import { TextHelpControls } from '../../../shared/ui/TextHelpControls.tsx';
import { shownText } from '../../domain/preview.ts';
import type { DeclarationFrame } from '../../ui/DeclarationPage.tsx';
import { languageName } from '../../ui/language-name.ts';
import type { OpenDrawer } from '../application/tracker-state.ts';
import { fixedOf, problemsOf, referenceOf, type TrackerDraft } from '../domain/tracker-draft.ts';
import { REFUSAL_PLACES, type RefusalPlace } from '../domain/refusal-fields.ts';
import { actionFor } from '../domain/help-action.ts';
import { DEFAULT_SCOPE, STORAGE_KINDS, type TrackerListing } from '../domain/tracker-model.ts';
import type { TrackersEnv } from './tracker-env.ts';
import { TABLE_ID } from './TrackersTable.tsx';
import { KIND_PHRASES, keptForText, refusalText, sourceText } from './tracker-words.ts';

const SINCE_PHRASES = {
    added: 'declaration.trackers.drawer.since.added',
    edited: 'declaration.trackers.drawer.since.edited',
} as const;

export interface TrackerDrawerProps {
    readonly env: TrackersEnv;
    readonly frame: DeclarationFrame;
    readonly drawer: OpenDrawer;
    readonly listing: TrackerListing;
    readonly scope: number;
    readonly busy: boolean;
}

const ID = 'cc-trackers-drawer';

export function TrackerDrawer({ env, frame, drawer, listing, scope, busy }: TrackerDrawerProps): JSX.Element {
    const { translator, format } = usePage();
    const { t } = translator;
    const { locale } = useKit();
    const { store } = env;
    const { draft } = drawer;
    const row = listing.trackers.find((candidate) => candidate.id === draft.id) ?? null;
    const fixed = fixedOf(row);
    const problems = problemsOf(draft, listing.trackers);
    const inStore = scope !== DEFAULT_SCOPE;
    const scopeLocale = inStore ? (env.stores.find((view) => view.id === scope)?.locale ?? env.defaultLocale) : env.defaultLocale;
    const language = languageName(scopeLocale, locale);
    const defaultLanguage = languageName(env.defaultLocale, locale);
    const scopeName = inStore ? (env.stores.find((view) => view.id === scope)?.name ?? language) : language;
    const reference = referenceOf(row);
    const refusal = drawer.refusal;
    const refusedAt = (place: RefusalPlace): readonly string[] =>
        refusal !== null && REFUSAL_PLACES[refusal.reason] === place ? [refusalText(refusal, t)] : [];

    const patternProblems = [
        ...(drawer.tried && problems.pattern === 'required' ? [t('declaration.trackers.error.patternRequired')] : []),
        ...(drawer.tried && problems.pattern === 'taken' ? [t('declaration.trackers.error.patternTaken')] : []),
        ...refusedAt('pattern'),
    ];
    const categoryProblems = [
        ...(drawer.tried && problems.category === 'required' ? [t('declaration.trackers.error.categoryRequired')] : []),
        ...refusedAt('category'),
    ];
    const categoryOptions = [
        { value: '', label: t('declaration.trackers.drawer.categoryChoose') },
        ...frame.categories.map((category) => ({
            value: category.code,
            label: shownText(category, scope, null).name || t('declaration.trackers.untitled'),
        })),
        ...(draft.category === '' || frame.categories.some((category) => category.code === draft.category)
            ? []
            : [{ value: draft.category, label: draft.category }]),
    ];
    const set = (change: Partial<TrackerDraft>): void => store.change(change);
    const action = actionFor(scope, reference.purpose);
    const purposeEmpty = inStore && draft.purpose.trim() === '';
    const purposeHelp = purposeEmpty && row !== null && row.fallback.purpose !== ''
        ? t('declaration.trackers.drawer.storeEmpty', scopeName, defaultLanguage)
        : undefined;
    const keptFor = fixed.retention && row !== null ? keptForText(row, scope, listing.lifetimeDays, translator) : draft.retention;
    const since = row?.change ?? null;
    const meta = row === null
        ? undefined
        : since === null
            ? sourceText(row, translator, format)
            : t(SINCE_PHRASES[since], sourceText(row, translator, format), listing.changes.revision);

    const actions = (
        <>
            <Button variant="primary" icon="check" busy={busy} onClick={store.save}>
                {busy
                    ? t('declaration.trackers.drawer.saving')
                    : draft.id === null
                        ? t('declaration.trackers.drawer.save.add')
                        : t('declaration.trackers.drawer.save.edit')}
            </Button>
            <Button variant="secondary" onClick={store.close}>{t('declaration.trackers.drawer.cancel')}</Button>
        </>
    );
    const removable = draft.id !== null && row !== null && !row.required && !drawer.confirmingRemoval;

    return (
        <Drawer
            title={draft.id === null ? t('declaration.trackers.drawer.add') : t('declaration.trackers.drawer.edit')}
            aside={meta === undefined ? undefined : <span class="cc-trackers__meta">{meta}</span>}
            onClose={store.close}
            actions={actions}
            destructive={removable ? { label: t('declaration.trackers.drawer.remove'), onClick: store.askRemoval } : undefined}
            returnFocusId={draft.id === null ? undefined : rowOpenerId(TABLE_ID, String(draft.id))}
        >
            <div class="cc-trackers__drawer">
                {fixed.identity && row !== null ? (
                    <Notice tone="info" icon="lock" muted>
                        {row.followsLifetime ? t('declaration.trackers.drawer.builtInLifetime') : t('declaration.trackers.drawer.builtIn')}
                    </Notice>
                ) : null}
                {refusedAt('drawer').map((text) => <Notice key={text} tone="error" role="alert">{text}</Notice>)}
                <FieldRow
                    controlId={`${ID}-pattern`}
                    label={t('declaration.trackers.drawer.name')}
                    help={fixed.identity || patternProblems.length > 0 ? undefined : t('declaration.trackers.drawer.nameHelp')}
                    problems={patternProblems}
                >
                    <TextInput
                        id={`${ID}-pattern`}
                        value={draft.pattern}
                        onInput={(pattern) => set({ pattern })}
                        disabled={fixed.identity}
                        invalid={patternProblems.length > 0}
                        placeholder={t('declaration.trackers.drawer.namePlaceholder')}
                        mono
                        width="full"
                    />
                </FieldRow>
                <div class="cc-trackers__grid">
                    <FieldRow
                        controlId={`${ID}-kind`}
                        label={t('declaration.trackers.drawer.kind')}
                        help={fixed.kind ? t('declaration.trackers.drawer.kindFixed') : undefined}
                    >
                        <SelectInput
                            id={`${ID}-kind`}
                            value={draft.kind}
                            options={STORAGE_KINDS.map((kind) => ({ value: kind, label: t(KIND_PHRASES[kind]) }))}
                            onChange={(value) => set({ kind: STORAGE_KINDS.find((kind) => kind === value) ?? draft.kind })}
                            disabled={fixed.kind}
                            width="full"
                        />
                    </FieldRow>
                    <FieldRow controlId={`${ID}-category`} label={t('declaration.trackers.drawer.category')} problems={categoryProblems}>
                        <SelectInput
                            id={`${ID}-category`}
                            value={draft.category}
                            options={categoryOptions}
                            onChange={(category) => set({ category })}
                            disabled={fixed.identity}
                            invalid={categoryProblems.length > 0}
                            width="full"
                        />
                    </FieldRow>
                    <FieldRow controlId={`${ID}-provider`} label={t('declaration.trackers.drawer.provider')} problems={refusedAt('provider')}>
                        <TextInput
                            id={`${ID}-provider`}
                            value={draft.provider}
                            onInput={(provider) => set({ provider })}
                            disabled={fixed.identity}
                            invalid={refusedAt('provider').length > 0}
                            placeholder={t('declaration.trackers.drawer.providerPlaceholder')}
                            width="full"
                        />
                    </FieldRow>
                    <FieldRow
                        controlId={`${ID}-providerUrl`}
                        label={t('declaration.trackers.drawer.providerUrl')}
                        help={t('declaration.trackers.drawer.providerUrlHelp')}
                        problems={refusedAt('providerUrl')}
                    >
                        <TextInput
                            id={`${ID}-providerUrl`}
                            value={draft.providerUrl}
                            onInput={(providerUrl) => set({ providerUrl })}
                            disabled={fixed.identity}
                            invalid={refusedAt('providerUrl').length > 0}
                            placeholder={t('declaration.trackers.drawer.providerUrlPlaceholder')}
                            mono
                            width="full"
                        />
                    </FieldRow>
                </div>
                <div class="cc-trackers__language">
                    <FieldRow
                        controlId={`${ID}-purpose`}
                        label={t('declaration.trackers.drawer.purpose')}
                        tag={language}
                        help={purposeHelp}
                        problems={refusedAt('purpose')}
                        origin={
                            <>
                                <TextHelpControls
                                    help={env.textHelp}
                                    action={action}
                                    state={drawer.help}
                                    onAsk={store.help}
                                    onDiscard={store.discardHelp}
                                    unansweredText={t('declaration.trackers.help.unanswered')}
                                    failedText={t('declaration.trackers.help.failed')}
                                />
                                {inStore ? (
                                    <div class="cc-trackers__reference">
                                        <strong>{t('declaration.trackers.drawer.reference', defaultLanguage)}</strong>{' '}
                                        {reference.purpose === '' ? t('declaration.trackers.drawer.noReference') : reference.purpose}
                                    </div>
                                ) : null}
                            </>
                        }
                    >
                        <TextArea
                            id={`${ID}-purpose`}
                            value={draft.purpose}
                            onInput={(purpose) => set({ purpose })}
                            invalid={refusedAt('purpose').length > 0}
                            placeholder={inStore ? (row?.fallback.purpose ?? '') : t('declaration.trackers.drawer.purposePlaceholder')}
                            rows={3}
                        />
                    </FieldRow>
                    <FieldRow
                        controlId={`${ID}-retention`}
                        label={t('declaration.trackers.drawer.keptFor')}
                        tag={language}
                        problems={refusedAt('retention')}
                    >
                        <TextInput
                            id={`${ID}-retention`}
                            value={keptFor}
                            onInput={(retention) => set({ retention })}
                            disabled={fixed.retention}
                            invalid={refusedAt('retention').length > 0}
                            placeholder={inStore ? (row?.fallback.retention ?? '') : t('declaration.trackers.drawer.keptForPlaceholder')}
                            width="full"
                        />
                    </FieldRow>
                </div>
                {drawer.confirmingRemoval ? (
                    <Notice tone="error" role="alert">
                        <p>{t('declaration.trackers.drawer.removeConfirm', draft.pattern)}</p>
                        <span class="hui-actions">
                            <Button variant="tertiary" busy={busy} onClick={store.remove}>{t('declaration.trackers.drawer.removeIt')}</Button>
                            <Button variant="link" onClick={store.keepTracker}>{t('declaration.trackers.drawer.keep')}</Button>
                        </span>
                    </Notice>
                ) : null}
            </div>
        </Drawer>
    );
}
