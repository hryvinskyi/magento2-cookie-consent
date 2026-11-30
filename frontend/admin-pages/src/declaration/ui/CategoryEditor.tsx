/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

/**
 * The name and description of the category being edited, in the scope the bar picked, with the code it has (or will
 * get from its name) and what is wrong with the text once Done was pressed. A long description is said to be long as
 * it is typed. In a store view an empty field shows the default text, and says so.
 */
import type { JSX } from 'preact';
import { Button, FieldRow, TextArea, TextInput } from '@hryvinskyi/admin-ui';
import { usePage } from '../../shared/ui/page-context.tsx';
import type { Editing } from '../application/declaration-state.ts';
import { problemsOf, type DescriptionProblem, type NameProblem } from '../domain/category-draft.ts';
import { codeFromName } from '../domain/code-from-name.ts';
import { DEFAULT_SCOPE, type CategoryText, type Limits } from '../domain/model.ts';

const NAME_PROBLEMS = {
    required: 'declaration.category.nameRequired',
    tooLong: 'declaration.category.nameTooLong',
} as const satisfies Record<NameProblem, string>;

const DESCRIPTION_PROBLEMS = {
    required: 'declaration.category.descriptionRequired',
    long: 'declaration.category.descriptionLong',
    tooLong: 'declaration.category.descriptionTooLong',
} as const satisfies Record<DescriptionProblem, string>;

export interface CategoryEditorProps {
    readonly editing: Editing;
    readonly scope: number;
    /** The scope's name for the line under an empty store-view field. */
    readonly scopeName: string;
    /** What an empty field of a store view shows. */
    readonly fallback: CategoryText;
    readonly limits: Limits;
    /** The codes taken, for the code a new category will get. */
    readonly taken: readonly string[];
    readonly busy: boolean;
    readonly deletable: boolean;
    readonly onChange: (change: { readonly name?: string; readonly description?: string }) => void;
    readonly onDone: () => void;
    readonly onCancel: () => void;
    readonly onDelete: () => void;
}

export function CategoryEditor(props: CategoryEditorProps): JSX.Element {
    const { editing, scope, limits, busy } = props;
    const { t } = usePage().translator;
    const { draft } = editing;
    const id = `cookie-consent-category-${draft.isNew ? 'new' : draft.code}`;
    const problems = problemsOf(draft, scope, limits);
    const nameProblems = editing.tried && problems.name !== null ? [t(NAME_PROBLEMS[problems.name], limits.name)] : [];
    const descriptionError = problems.description === 'tooLong' || (editing.tried && problems.description === 'required');
    const descriptionProblems = descriptionError && problems.description !== null
        ? [t(DESCRIPTION_PROBLEMS[problems.description], limits.description)]
        : [];
    const hint = problems.description === 'long' ? t(DESCRIPTION_PROBLEMS.long, limits.descriptionHint) : undefined;
    const inStore = scope !== DEFAULT_SCOPE;
    const empty = t('declaration.category.storeEmpty', props.scopeName);
    const code = draft.isNew
        ? t('declaration.category.newCode', codeFromName(draft.name, props.taken))
        : t('declaration.category.code', draft.code);
    return (
        <div class="cc-declaration__editor">
            <FieldRow
                controlId={`${id}-name`}
                label={t('declaration.category.name')}
                help={inStore && draft.name.trim() === '' ? empty : code}
                problems={nameProblems}
            >
                <TextInput
                    id={`${id}-name`}
                    value={draft.name}
                    onInput={(name) => props.onChange({ name })}
                    invalid={nameProblems.length > 0}
                    placeholder={inStore ? props.fallback.name : undefined}
                    width="long"
                />
            </FieldRow>
            <FieldRow
                controlId={`${id}-description`}
                label={t('declaration.category.description')}
                help={inStore && draft.description.trim() === '' ? empty : hint}
                problems={descriptionProblems}
            >
                <TextArea
                    id={`${id}-description`}
                    value={draft.description}
                    onInput={(description) => props.onChange({ description })}
                    invalid={descriptionProblems.length > 0}
                    placeholder={inStore ? props.fallback.description : undefined}
                    max={limits.description}
                />
            </FieldRow>
            <div class="hui-actions">
                <Button variant="tertiary" onClick={props.onDone} busy={busy}>
                    {busy ? t('declaration.category.saving') : t('declaration.category.done')}
                </Button>
                {draft.isNew ? <Button variant="link" onClick={props.onCancel}>{t('declaration.confirm.cancel')}</Button> : null}
                {props.deletable ? <Button variant="link" onClick={props.onDelete}>{t('declaration.category.delete')}</Button> : null}
            </div>
        </div>
    );
}
