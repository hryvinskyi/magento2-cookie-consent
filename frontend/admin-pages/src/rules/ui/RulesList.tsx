/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

/**
 * The card's content: while the rules load, placeholder rows; when they cannot be loaded, the card says the storefront
 * keeps applying the rules as they were last saved, with *Try again*; with no rules at all, where to start; else the
 * merchant's own rules followed by the rows other modules contribute.
 */
import type { JSX } from 'preact';
import { CardState } from '@hryvinskyi/admin-ui';
import { canRetry, failureText } from '../../shared/failure.ts';
import { usePage } from '../../shared/ui/page-context.tsx';
import type { Problem, Remote, RemoteKind, RowProblem } from '../application/rules-state.ts';
import type { Listing } from '../domain/model.ts';
import { ContributedRowItem } from './ContributedRowItem.tsx';
import { RuleRow } from './RuleRow.tsx';

export interface RulesListProps {
    readonly listing: Remote<Listing>;
    /** The rules this visit added. */
    readonly added: readonly number[];
    /** The rule open in the drawer. */
    readonly openId: number | null;
    readonly busy: boolean;
    readonly rowProblem: RowProblem | null;
    readonly onOpen: (id: number) => void;
    readonly onToggle: (id: number, on: boolean) => void;
    readonly onCategory: (id: number, category: string) => void;
    readonly onDismissProblem: () => void;
    readonly onRetry: () => void;
}

function Skeleton(): JSX.Element {
    const { t } = usePage().translator;
    return (
        <ul class="cc-rules__list" aria-busy="true" aria-label={t('rules.loading')}>
            {[0, 1, 2, 3, 4].map((row) => (
                <li key={row} class="cc-rules__row cc-rules__row--skeleton">
                    <span class="cc-rules__skeleton-tile" />
                    <span class="cc-rules__skeleton-lines"><span /><span /></span>
                    <span class="cc-rules__skeleton-control" />
                </li>
            ))}
        </ul>
    );
}

export function RulesList(props: RulesListProps): JSX.Element {
    const { t } = usePage().translator;
    const states: { [K in RemoteKind]: (remote: Remote<Listing, K>) => JSX.Element } = {
        loading: () => <Skeleton />,
        failed: (remote) => (
            <CardState
                kind="failed"
                title={t('rules.failed.title')}
                text={failureText(remote.failure, t, t('rules.failed.text'))}
                action={canRetry(remote.failure) ? { label: t('rules.retry'), onClick: props.onRetry } : undefined}
            />
        ),
        loaded: (remote) => {
            const listing = remote.value;
            if (listing.rules.length === 0 && listing.contributed.length === 0) {
                return <CardState kind="empty" title={t('rules.empty.title')} text={t('rules.empty.text')} />;
            }
            return (
                <ul class="cc-rules__list" aria-label={t('rules.list.label')}>
                    {listing.rules.map((rule) => (
                        <RuleRow
                            key={rule.id}
                            rule={rule}
                            categories={listing.categories}
                            days={listing.days}
                            staleDays={listing.staleDays}
                            justAdded={props.added.includes(rule.id)}
                            open={props.openId === rule.id}
                            busy={props.busy}
                            problem={rowProblemOf(props.rowProblem, rule.id)}
                            onOpen={() => props.onOpen(rule.id)}
                            onToggle={(on) => props.onToggle(rule.id, on)}
                            onCategory={(category) => props.onCategory(rule.id, category)}
                            onDismissProblem={props.onDismissProblem}
                        />
                    ))}
                    {listing.contributed.map((row, index) => (
                        <ContributedRowItem key={`${row.source}:${index}`} row={row} categories={listing.categories} />
                    ))}
                </ul>
            );
        },
    };
    return drawRemote(states, props.listing);
}

function drawRemote<K extends RemoteKind>(
    states: { [P in RemoteKind]: (remote: Remote<Listing, P>) => JSX.Element },
    remote: Remote<Listing, K>,
): JSX.Element {
    return states[remote.kind](remote);
}

const rowProblemOf = (rowProblem: RowProblem | null, id: number): Problem | null =>
    rowProblem !== null && rowProblem.id === id ? rowProblem.problem : null;
