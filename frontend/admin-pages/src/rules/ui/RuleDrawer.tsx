/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

/**
 * The drawer a rule is added or edited in: its name, under it where a stored rule came from or, for one started from a
 * host, which host, its kind (chosen when a rule is added, shown locked after),
 * its addresses, the category it waits for and, for an embed, whether a placeholder stands in its place, what it is
 * called and a picture of it. For a stored rule, what it held back in the last days, with the pages it was seen on,
 * and, for one that stopped matching, why that may be and which host probably replaced it. A rule that is stored can
 * be deleted from the footer, after one confirmation that says what follows.
 *
 * A refusal or a failure of the last save or delete shows at the top and leaves the drawer open. While a write is on
 * its way the drawer cannot be left, so its answer is never lost.
 */
import type { JSX } from 'preact';
import { Badge, Button, FieldRow, Drawer, Notice, SegmentedControl, SelectInput, Switch, TextInput } from '@hryvinskyi/admin-ui';
import { usePage } from '../../shared/ui/page-context.tsx';
import type { DrawerState } from '../application/rules-state.ts';
import type { CategoryOption, Kind, Rule, SeenAddress } from '../domain/model.ts';
import {
    placeholderName,
    withAnotherPattern,
    withCategory,
    withKind,
    withLabel,
    withPattern,
    withPlaceholder,
    withPlaceholderTitle,
    withoutPattern,
    type Draft,
} from '../domain/rule-draft.ts';
import { categoryChoices, categoryName } from '../domain/rule-view.ts';
import { AddressFields } from './AddressFields.tsx';
import { PlaceholderPreview } from './PlaceholderPreview.tsx';
import { openerId, KIND_PHRASES } from './RuleRow.tsx';
import { problemText, refusalText, sourceText } from './rules-words.ts';

export interface RuleDrawerProps {
    readonly drawer: DrawerState;
    readonly categories: readonly CategoryOption[];
    /** The stored rule being edited, as the list holds it now; null for a rule not yet added. */
    readonly rule: Rule | null;
    readonly days: number;
    readonly staleDays: number;
    readonly busy: boolean;
    readonly onChange: (draft: Draft) => void;
    readonly onClose: () => void;
    readonly onSave: () => void;
    readonly onAskDelete: () => void;
    readonly onKeep: () => void;
    readonly onDelete: () => void;
}

const FIELD = 'cc-rules-drawer';

/** The kinds a rule may be added as. */
const ADDED_KINDS: readonly Kind[] = ['script', 'embed'];

function Seen({ seen, days }: { readonly seen: readonly SeenAddress[]; readonly days: number }): JSX.Element {
    const { t, tn, list } = usePage().translator;
    const pages = (entry: SeenAddress): string => {
        if (entry.paths.length === 0) {
            return entry.morePaths === 0 ? '' : tn('rules.drawer.pages', entry.morePaths);
        }
        const paths = list(entry.paths);
        return entry.morePaths === 0 ? paths : tn('rules.drawer.morePages', entry.morePaths, paths);
    };
    return (
        <div class="cc-rules__seen">
            <span class="cc-rules__seen-title">{t('rules.drawer.seen', days)}</span>
            {seen.map((entry) => (
                <div key={entry.address} class="cc-rules__seen-entry">
                    <span class="cc-rules__seen-address">{entry.address}</span>
                    <span class="cc-rules__seen-pages">{pages(entry)}</span>
                </div>
            ))}
        </div>
    );
}

export function RuleDrawer(props: RuleDrawerProps): JSX.Element {
    const { drawer, categories, rule, busy } = props;
    const { draft } = drawer;
    const { translator, format } = usePage();
    const { t } = translator;
    const isNew = draft.id === null;
    const embed = draft.kind === 'embed';
    const problem = drawer.problem;
    const refusal = problem !== null && problem.kind === 'refused' ? problem.refusal : null;
    const nameOfCategory = categoryName(categories, draft.category);
    const stale = rule !== null && rule.stale && rule.active;
    const meta = rule !== null
        ? sourceText(rule, translator, format)
        : (draft.host === null ? '' : t('rules.drawer.fromHost', draft.host));
    const change = (next: Draft): void => props.onChange(next);
    const close = (): void => {
        if (!busy) {
            props.onClose();
        }
    };
    const save = (
        <Button variant="primary" iconEnd="check" busy={busy && !drawer.confirmingDelete} onClick={props.onSave}>
            {busy && !drawer.confirmingDelete ? t('rules.drawer.saving') : t(isNew ? 'rules.drawer.addSave' : 'rules.drawer.save')}
        </Button>
    );
    return (
        <Drawer
            title={t(isNew ? 'rules.drawer.add' : 'rules.drawer.edit')}
            aside={meta === '' ? undefined : <span class="cc-rules__drawer-meta">{meta}</span>}
            onClose={close}
            returnFocusId={draft.id === null ? undefined : openerId(draft.id)}
            actions={(
                <>
                    {save}
                    <Button variant="secondary" onClick={close}>{t('rules.drawer.cancel')}</Button>
                </>
            )}
            destructive={isNew || drawer.confirmingDelete ? undefined : { label: t('rules.drawer.deleteLink'), onClick: props.onAskDelete }}
        >
            <div class="cc-rules__form">
                {problem === null ? null : (
                    <Notice tone="error" role="alert">
                        {problemText(problem, translator, 'rules.drawer.failed')}
                    </Notice>
                )}
                <FieldRow controlId={`${FIELD}-name`} label={t('rules.drawer.name')}>
                    <TextInput id={`${FIELD}-name`} width="full" value={draft.label} onInput={(label) => change(withLabel(draft, label))} />
                </FieldRow>
                <FieldRow
                    controlId={`${FIELD}-kind`}
                    label={t('rules.drawer.kind')}
                    labelFor={false}
                    help={isNew ? undefined : t('rules.drawer.kindLocked')}
                >
                    {isNew ? (
                        <SegmentedControl
                            label={t('rules.drawer.kind')}
                            value={draft.kind}
                            options={ADDED_KINDS.map((kind) => ({ value: kind, label: t(KIND_PHRASES[kind]) }))}
                            onChange={(value) => change(withKind(draft, ADDED_KINDS.find((kind) => kind === value) ?? 'script'))}
                        />
                    ) : (
                        <Badge variant="fixed">{t(KIND_PHRASES[draft.kind])}</Badge>
                    )}
                </FieldRow>
                <AddressFields
                    draft={draft}
                    tried={drawer.tried}
                    refusedPattern={refusal === null ? '' : refusal.pattern}
                    refusalText={refusal === null ? null : refusalText(refusal, translator)}
                    onChange={(index, value) => change(withPattern(draft, index, value))}
                    onAdd={() => change(withAnotherPattern(draft))}
                    onRemove={(index) => change(withoutPattern(draft, index))}
                />
                <FieldRow controlId={`${FIELD}-category`} label={t('rules.drawer.waitsFor')}>
                    <SelectInput
                        id={`${FIELD}-category`}
                        width="medium"
                        value={draft.category}
                        options={categoryChoices(categories, draft.category).map((category) => ({
                            value: category.code,
                            label: category.name,
                        }))}
                        onChange={(category) => change(withCategory(draft, category))}
                    />
                </FieldRow>
                {embed ? (
                    <div class="cc-rules__placeholder">
                        <FieldRow controlId={`${FIELD}-placeholder`} label={t('rules.drawer.placeholder')}>
                            <Switch
                                id={`${FIELD}-placeholder`}
                                checked={draft.placeholder}
                                onChange={(on) => change(withPlaceholder(draft, on))}
                            />
                        </FieldRow>
                        {draft.placeholder ? (
                            <>
                                <FieldRow controlId={`${FIELD}-title`} label={t('rules.drawer.placeholderTitle')}>
                                    <TextInput
                                        id={`${FIELD}-title`}
                                        width="long"
                                        value={draft.placeholderTitle}
                                        onInput={(title) => change(withPlaceholderTitle(draft, title))}
                                    />
                                </FieldRow>
                                <PlaceholderPreview shown={placeholderName(draft)} category={nameOfCategory} />
                            </>
                        ) : null}
                    </div>
                ) : null}
                {rule !== null && rule.seen.length > 0 ? <Seen seen={rule.seen} days={props.days} /> : null}
                {stale ? (
                    <Notice tone="warning" role="status">
                        {rule.replacement === null
                            ? t('rules.drawer.stale', props.staleDays)
                            : t('rules.drawer.staleReplaced', props.staleDays, rule.replacement)}
                    </Notice>
                ) : null}
                {drawer.confirmingDelete ? (
                    <Notice tone="error" role="alert">
                        <p>{t('rules.drawer.deleteAsk')}</p>
                        <span class="hui-actions">
                            <Button variant="tertiary" busy={busy} onClick={props.onDelete}>
                                {busy ? t('rules.drawer.deleting') : t('rules.drawer.deleteConfirm')}
                            </Button>
                            <Button variant="link" onClick={props.onKeep}>{t('rules.drawer.deleteKeep')}</Button>
                        </span>
                    </Notice>
                ) : null}
            </div>
        </Drawer>
    );
}
