/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

/**
 * The "New rule" form of the Blocking card: the name, Script or Embed, the part of the address that is held back,
 * and the category the rule waits for. "Add rule" adds it to the draft — refused, with the problem under the
 * address, while the address is empty or another rule already holds it back — and "Cancel" closes the form.
 *
 * The form holds its own draft from the one it opens with (empty, or a suggestion's name and category); nothing is
 * stored before "Save all".
 */
import type { JSX } from 'preact';
import { useState } from 'preact/hooks';
import { describedBy, FieldRow, SegmentedControl, TextInput } from '@hryvinskyi/admin-ui';
import { Button, SelectInput, useT, type SelectOption } from '@hryvinskyi/admin-setup-wizard';
import type { NewRuleKind, RuleDraft } from '../../domain/blocking-draft.ts';
import { withValue } from '../shared/category-options.ts';

export type AddAnswer = 'added' | 'taken';

export interface NewRuleFormProps {
    readonly initial: RuleDraft;
    readonly options: readonly SelectOption[];
    readonly onAdd: (draft: RuleDraft) => AddAnswer;
    readonly onCancel: () => void;
}

type Problem = 'address_missing' | 'taken' | null;

const PROBLEMS: { readonly [K in Exclude<Problem, null>]: string } = {
    address_missing: 'cookie_consent.blocking.address_missing',
    taken: 'cookie_consent.blocking.address_taken',
};

const KINDS: readonly NewRuleKind[] = ['script', 'embed'];
const isNewRuleKind = (raw: string): raw is NewRuleKind => KINDS.some((kind) => kind === raw);

const ID = 'cookie-consent-new-rule';

export function NewRuleForm({ initial, options, onAdd, onCancel }: NewRuleFormProps): JSX.Element {
    const { t } = useT();
    const [draft, setDraft] = useState<RuleDraft>(initial);
    const [problem, setProblem] = useState<Problem>(null);
    const change = (patch: Partial<Omit<RuleDraft, 'suggestion'>>): void => {
        setDraft({ ...draft, ...patch });
        setProblem(null);
    };
    const add = (): void => {
        if (draft.address.trim() === '') {
            setProblem('address_missing');
            return;
        }
        if (onAdd(draft) === 'taken') {
            setProblem('taken');
        }
    };
    const problems = problem === null ? [] : [t(PROBLEMS[problem])];
    return (
        <div
            data-role="new-rule"
            style={{ display: 'flex', flexDirection: 'column', gap: '16px', padding: '18px 22px 20px', background: 'var(--hui-subtle)' }}
        >
            <div style={{ fontSize: '14px', fontWeight: 700 }}>{t('cookie_consent.blocking.new_rule')}</div>
            <div style={{ display: 'grid', gridTemplateColumns: 'repeat(auto-fit, minmax(220px, 1fr))', gap: '16px 20px' }}>
                <FieldRow controlId={`${ID}-name`} label={t('cookie_consent.blocking.field.name')}>
                    <TextInput id={`${ID}-name`} value={draft.title} width="full" onInput={(title) => change({ title })} />
                </FieldRow>
                <FieldRow controlId={`${ID}-kind`} label={t('cookie_consent.blocking.field.kind')} labelFor={false}>
                    <SegmentedControl
                        label={t('cookie_consent.blocking.field.kind')}
                        value={draft.kind}
                        options={[
                            { value: 'script', label: t('cookie_consent.blocking.kind.script') },
                            { value: 'embed', label: t('cookie_consent.blocking.kind.embed') },
                        ]}
                        onChange={(kind) => {
                            if (isNewRuleKind(kind)) {
                                change({ kind });
                            }
                        }}
                    />
                </FieldRow>
            </div>
            <FieldRow
                controlId={`${ID}-address`}
                label={t('cookie_consent.blocking.field.address')}
                help={t('cookie_consent.blocking.field.address_help')}
                problems={problems}
            >
                <TextInput
                    id={`${ID}-address`}
                    value={draft.address}
                    mono
                    width="full"
                    invalid={problem !== null}
                    describedBy={describedBy(`${ID}-address`, { help: true, error: problem !== null })}
                    onInput={(address) => change({ address })}
                />
            </FieldRow>
            <FieldRow controlId={`${ID}-category`} label={t('cookie_consent.blocking.field.waits_for')}>
                <SelectInput
                    id={`${ID}-category`}
                    value={draft.category}
                    options={withValue(options, draft.category)}
                    width="medium"
                    onChange={(category) => change({ category })}
                />
            </FieldRow>
            <div class="hui-actions">
                <Button variant="secondary" onClick={add}>{t('cookie_consent.blocking.add')}</Button>
                <Button variant="link" onClick={onCancel}>{t('cookie_consent.blocking.cancel')}</Button>
            </div>
        </div>
    );
}
