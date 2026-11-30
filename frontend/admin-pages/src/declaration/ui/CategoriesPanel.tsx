/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

/**
 * The Categories tab: the categories in the order visitors see them, a new one being added at the end, and beside
 * them (under them on a narrow page) the cookie settings as the scope's visitors see them.
 */
import type { JSX } from 'preact';
import type { Translator } from '@hryvinskyi/admin-ui';
import { usePage } from '../../shared/ui/page-context.tsx';
import type { DeclarationControls } from '../application/use-declaration.ts';
import type { Confirmation, ConfirmationKind, DeclarationState } from '../application/declaration-state.ts';
import { canMove } from '../domain/category-order.ts';
import { DEFAULT_SCOPE, type CategoryRow, type Limits } from '../domain/model.ts';
import { previewOf, shownText } from '../domain/preview.ts';
import { CategoryEditor } from './CategoryEditor.tsx';
import { CategoryItem } from './CategoryItem.tsx';
import { CategoryPreview } from './CategoryPreview.tsx';

export interface CategoriesPanelProps {
    readonly rows: readonly CategoryRow[];
    readonly controls: DeclarationControls;
    readonly limits: Limits;
    /** The scope's name: its store view's, or the default texts' language. */
    readonly scopeName: string;
    /** The default texts' language, for the badge of a store view that shows them. */
    readonly defaultLanguage: string;
}

interface Worded {
    readonly text: string;
    readonly action: string;
}

/** The words of each confirmation; `nameOf` gives the name of the category it is about. */
function confirmationWords<K extends ConfirmationKind>(
    confirmation: Confirmation<K>,
    t: Translator['t'],
    nameOf: (code: string) => string,
    rows: readonly CategoryRow[],
    draftName: string,
): Worded {
    const words: { [P in ConfirmationKind]: (current: Confirmation<P>) => Worded } = {
        offer: (current) => ({
            text: t(current.offered ? 'declaration.confirm.offerOn' : 'declaration.confirm.offerOff', nameOf(current.code)),
            action: t('declaration.confirm.askAgain'),
        }),
        add: () => ({ text: t('declaration.confirm.add', draftName), action: t('declaration.confirm.askAgain') }),
        delete: (current) => ({
            text: t(
                rows.find((row) => row.code === current.code)?.offered === true
                    ? 'declaration.confirm.deleteOffered'
                    : 'declaration.confirm.deleteNotOffered',
                nameOf(current.code),
            ),
            action: t('declaration.confirm.deleteIt'),
        }),
    };
    return words[confirmation.kind](confirmation);
}

const confirmationCode = (confirmation: Confirmation | null): string | null =>
    confirmation === null || confirmation.kind === 'add' ? null : confirmation.code;

export function CategoriesPanel({ rows, controls, limits, scopeName, defaultLanguage }: CategoriesPanelProps): JSX.Element {
    const { t } = usePage().translator;
    const state: DeclarationState = controls.state;
    const draft = state.editing?.draft ?? null;
    const nameOf = (code: string): string => {
        const row = rows.find((candidate) => candidate.code === code);
        const name = row === undefined ? '' : shownText(row, state.scope, draft).name;
        return name === '' ? t('declaration.category.untitled') : name;
    };
    const worded = state.confirm === null
        ? null
        : confirmationWords(state.confirm, t, nameOf, rows, draft?.name.trim() ?? '');
    const refusedCode = state.outcome?.kind === 'refused' ? state.outcome.code : null;
    const refusal = state.outcome?.kind === 'refused' ? state.outcome.refusal : null;
    const taken = rows.map((row) => row.code);
    const editor = (row: CategoryRow | null): JSX.Element | null => (state.editing === null ? null : (
        <CategoryEditor
            editing={state.editing}
            scope={state.scope}
            scopeName={scopeName}
            fallback={row?.fallback ?? { name: '', description: '' }}
            limits={limits}
            taken={taken}
            busy={state.busy}
            deletable={row !== null && !row.essential}
            onChange={controls.changeDraft}
            onDone={controls.finishEdit}
            onCancel={controls.closeEdit}
            onDelete={() => (row === null ? undefined : controls.askDelete(row.code))}
        />
    ));
    return (
        <div class="cc-declaration__cats">
            <ul class="cc-declaration__list">
                {rows.map((row, index) => {
                    const editing = draft !== null && !draft.isNew && draft.code === row.code;
                    return (
                        <CategoryItem
                            key={row.code}
                            code={row.code}
                            essential={row.essential}
                            offered={row.offered}
                            shown={shownText(row, state.scope, draft)}
                            trackers={row.trackers}
                            otherLanguage={state.scope === DEFAULT_SCOPE || row.ownText
                                ? null
                                : t('declaration.category.showsDefault', defaultLanguage)}
                            canMoveUp={canMove(rows, index, -1)}
                            canMoveDown={canMove(rows, index, 1)}
                            editing={editing}
                            busy={state.busy}
                            refusal={refusedCode === row.code ? refusal : null}
                            confirmation={confirmationCode(state.confirm) === row.code ? worded : null}
                            onMove={(step) => controls.move(row.code, step)}
                            onOffered={(offered) => controls.askOffered(row.code, offered)}
                            onEdit={() => (editing ? controls.closeEdit() : controls.startEdit(row.code))}
                            onShowTrackers={() => controls.showTrackers(row.code)}
                            onConfirm={controls.confirm}
                            onCancel={controls.cancelConfirm}
                        >
                            {editing ? editor(row) : null}
                        </CategoryItem>
                    );
                })}
                {draft === null || !draft.isNew ? null : (
                    <CategoryItem
                        code=""
                        isNew
                        essential={false}
                        offered
                        shown={{ name: draft.name.trim(), description: draft.description.trim() }}
                        trackers={0}
                        otherLanguage={null}
                        canMoveUp={false}
                        canMoveDown={false}
                        editing
                        busy={state.busy}
                        refusal={state.outcome?.kind === 'refused' && refusedCode === null ? refusal : null}
                        confirmation={state.confirm?.kind === 'add' ? worded : null}
                        onMove={() => undefined}
                        onOffered={() => undefined}
                        onEdit={controls.closeEdit}
                        onShowTrackers={() => undefined}
                        onConfirm={controls.confirm}
                        onCancel={controls.cancelConfirm}
                    >
                        {editor(null)}
                    </CategoryItem>
                )}
            </ul>
            <CategoryPreview categories={previewOf(rows, state.scope, draft)} />
        </div>
    );
}
