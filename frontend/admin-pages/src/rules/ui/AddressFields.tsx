/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

/**
 * The addresses of the rule in the drawer, one field each with a remove button (one field always stays), *Another
 * address*, and the help for the rule's kind. The first one is required: it says so once Save was pressed with it
 * empty. An address the server refused is marked, with the server's words for it.
 *
 * The help words the grammar as the server reads it: a host matches exactly, `*.` before it takes its subdomains
 * too, and what follows the host is the start of a path. An inline script's fields hold pieces of text its code
 * contains.
 */
import type { JSX } from 'preact';
import { Button, FieldRow, Icon, TextInput } from '@hryvinskyi/admin-ui';
import { usePage } from '../../shared/ui/page-context.tsx';
import type { Kind } from '../domain/model.ts';
import { canAddPattern, canRemovePattern, type Draft } from '../domain/rule-draft.ts';

/** The words of each kind's fields. */
const WORDS = {
    script: {
        label: 'rules.drawer.addresses',
        help: 'rules.drawer.help.script',
        field: 'rules.drawer.address',
        remove: 'rules.drawer.removeAddress',
        another: 'rules.drawer.anotherAddress',
        required: 'rules.drawer.addressRequired',
    },
    embed: {
        label: 'rules.drawer.addresses',
        help: 'rules.drawer.help.embed',
        field: 'rules.drawer.address',
        remove: 'rules.drawer.removeAddress',
        another: 'rules.drawer.anotherAddress',
        required: 'rules.drawer.addressRequired',
    },
    inline: {
        label: 'rules.drawer.fragments',
        help: 'rules.drawer.help.inline',
        field: 'rules.drawer.fragment',
        remove: 'rules.drawer.removeFragment',
        another: 'rules.drawer.anotherFragment',
        required: 'rules.drawer.fragmentRequired',
    },
} as const satisfies Record<Kind, Record<string, string>>;

export interface AddressFieldsProps {
    readonly draft: Draft;
    /** Save was pressed: an empty first address is shown as wrong. */
    readonly tried: boolean;
    /** The address the server refused as the rule gave it; empty for none. */
    readonly refusedPattern: string;
    /** The server's words for the refusal, when it is about an address. */
    readonly refusalText: string | null;
    readonly onChange: (index: number, value: string) => void;
    readonly onAdd: () => void;
    readonly onRemove: (index: number) => void;
}

const FIELD = 'cc-rules-address';

export function AddressFields(props: AddressFieldsProps): JSX.Element {
    const { t } = usePage().translator;
    const { draft } = props;
    const words = WORDS[draft.kind];
    const firstMissing = props.tried && (draft.patterns[0] ?? '').trim() === '';
    const refused = (value: string): boolean => props.refusedPattern !== '' && value.trim() === props.refusedPattern.trim();
    const problems = [
        ...(firstMissing ? [t(words.required)] : []),
        ...(props.refusalText !== null && draft.patterns.some(refused) ? [props.refusalText] : []),
    ];
    return (
        <FieldRow controlId={`${FIELD}-1`} label={t(words.label)} help={t(words.help)} problems={problems}>
            <div class="cc-rules__addresses">
                {draft.patterns.map((pattern, index) => (
                    // The position names the field: two fields may hold the same text while one is being typed.
                    <div key={index} class="cc-rules__address">
                        <TextInput
                            id={`${FIELD}-${index + 1}`}
                            mono
                            width="full"
                            label={t(words.field, index + 1)}
                            value={pattern}
                            invalid={(index === 0 && firstMissing) || refused(pattern)}
                            onInput={(value) => props.onChange(index, value)}
                        />
                        {canRemovePattern(draft) ? (
                            <button
                                type="button"
                                class="cc-rules__remove"
                                aria-label={t(words.remove, index + 1)}
                                onClick={() => props.onRemove(index)}
                            >
                                <Icon name="close" size={18} />
                            </button>
                        ) : null}
                    </div>
                ))}
                {canAddPattern(draft) ? (
                    <div class="cc-rules__another">
                        <Button variant="link" onClick={props.onAdd}>{t(words.another)}</Button>
                    </div>
                ) : null}
            </div>
        </FieldRow>
    );
}
