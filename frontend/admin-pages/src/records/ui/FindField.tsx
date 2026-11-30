/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

/**
 * The first thing on the page: find one record by the consent id a visitor or an authority quotes. Enter or *Find*
 * looks it up; an incomplete id is explained before anything is asked, and an id no record has is answered with the
 * two usual reasons, the retention worded from the settings. Under the field, until it says something else, a line
 * tells where a visitor finds their id.
 */
import type { JSX } from 'preact';
import { Button, describedBy, fieldIds, Icon, TextInput } from '@hryvinskyi/admin-ui';
import { failureText } from '../../shared/failure.ts';
import { usePage } from '../../shared/ui/page-context.tsx';
import type { FindProblem, FindState } from '../application/records-state.ts';
import type { NoticeFacts } from '../domain/model.ts';
import { retentionText } from './record-words.ts';

export interface FindFieldProps {
    readonly find: FindState;
    readonly notice: NoticeFacts;
    readonly onType: (text: string) => void;
    readonly onFind: () => void;
    readonly onClear: () => void;
}

const CONTROL = 'cc-records-find';

export function FindField({ find, notice, onType, onFind, onClear }: FindFieldProps): JSX.Element {
    const { translator } = usePage();
    const { t } = translator;
    const ids = fieldIds(CONTROL);
    const problems: { readonly [K in FindProblem['kind']]: (problem: FindProblem) => string } = {
        format: () => t('records.find.format', t('records.find.example')),
        'not-found': () => t('records.find.notFound', retentionText(notice, translator)),
        failed: (problem) => (problem.kind === 'failed' ? failureText(problem.failure, t, t('records.find.failed')) : ''),
    };
    const problem = find.problem === null ? null : problems[find.problem.kind](find.problem);

    return (
        <form
            class="cc-records__find"
            role="search"
            onSubmit={(event) => {
                event.preventDefault();
                onFind();
            }}
        >
            <label class="hui-field__label" id={ids.label} for={CONTROL}>{t('records.find.label')}</label>
            <div class="hui-input-row">
                <TextInput
                    id={CONTROL}
                    value={find.text}
                    onInput={onType}
                    mono
                    width="long"
                    type="search"
                    placeholder={t('records.find.example')}
                    invalid={problem !== null}
                    describedBy={describedBy(CONTROL, { help: problem === null, error: problem !== null })}
                />
                <Button variant="secondary" icon="search" busy={find.busy} onClick={onFind}>{t('records.find.button')}</Button>
                {find.text === '' ? null : <Button variant="link" onClick={onClear}>{t('records.find.clear')}</Button>}
            </div>
            {problem === null ? (
                <p class="hui-field__help" id={ids.help}>{t('records.find.help')}</p>
            ) : (
                <p class="hui-field__error" id={ids.error} role="alert">
                    <Icon name="error" size={16} filled />
                    {problem}
                </p>
            )}
        </form>
    );
}
