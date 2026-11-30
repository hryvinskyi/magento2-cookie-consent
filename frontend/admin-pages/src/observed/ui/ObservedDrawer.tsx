/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

/**
 * The drawer a waiting name opens in: what was seen and where, then the fields the declaration needs.
 *
 * - The head: the name, its kind, and whether the catalogue of known trackers recognises it (and by whom), else "Not
 *   recognised"; the pattern it is declared by when that is not the name itself.
 * - For a name set without consent: on what share of visits, and what holds its writer back — nothing, for a script
 *   from another host; for the shop's own code, that the code must wait, since a rule cannot hold it back.
 * - The facts: first and last seen, the visits of the last seven days with their share, the store views, the pages
 *   with their visits, and who set it.
 * - The form: the category (required: "Choose a category" when *Add to declaration* is pressed without one), *Also
 *   add a blocking rule* — offered and ticked for a name set without consent by a script from another host, absent
 *   for one the shop sets itself — the provider, the purpose with text help, and how long it is kept: the
 *   catalogue's value, said to be from the built-in list, else empty, since browsers report no expiry.
 * - *Add to declaration* and *Ignore* close the drawer on the name and move to the next row ("3 of 7"). Nothing is
 *   saved before one of them is pressed. A refusal of the rules is said in the drawer, which stays open.
 *
 * Names, hosts, paths and texts are drawn as text.
 */
import type { JSX } from 'preact';
import { Badge, Button, Drawer, FieldRow, Notice, rowOpenerId, SelectInput, TextArea, TextInput } from '@hryvinskyi/admin-ui';
import { failureText } from '../../shared/failure.ts';
import { usePage } from '../../shared/ui/page-context.tsx';
import { TextHelpControls } from '../../shared/ui/TextHelpControls.tsx';
import type { ObservedControls } from '../application/use-observed.ts';
import type { DrawerWrite, OpenDrawer } from '../application/observed-state.ts';
import { declaredAs, keptForFromCatalogue, problemsOf } from '../domain/declare-draft.ts';
import type { ObservedRow } from '../domain/model.ts';
import { blockOffered, isFlagged, positionOf, sharePercent } from '../domain/observed-view.ts';
import { TABLE_ID } from './InboxPanel.tsx';
import { categoryName, useObservedEnv } from './observed-env.tsx';
import { FLAG_SENTENCES, KIND_PHRASES, refusalText, SHARE_PHRASES } from './observed-words.ts';

const ID = 'cc-observed-drawer';

const DRAWER_FAILURES = {
    declare: 'observed.failed.declare',
    ignoreOne: 'observed.failed.ignoreOne',
} as const satisfies Record<DrawerWrite, string>;

export interface ObservedDrawerProps {
    readonly controls: ObservedControls;
    readonly drawer: OpenDrawer;
    readonly row: ObservedRow;
    readonly rows: readonly ObservedRow[];
    readonly total: number;
}

export function ObservedDrawer({ controls, drawer, row, rows, total }: ObservedDrawerProps): JSX.Element {
    const { translator, format, clock } = usePage();
    const { t, tn, list } = translator;
    const env = useObservedEnv();
    const { draft } = drawer;
    const writing = controls.state.writing;
    const declaring = writing === 'declare';
    const ignoring = writing === 'ignoreOne';
    const percent = format.percent(sharePercent(row.share));
    const sentences = FLAG_SENTENCES[row.flag];
    const categoryProblems = drawer.tried && problemsOf(draft).includes('category') ? [t('observed.field.categoryRequired')] : [];
    const categoryOptions = [
        { value: '', label: t('observed.field.categoryPlaceholder') },
        ...env.categories.map((category) => ({ value: category.code, label: category.name })),
    ];
    const pattern = declaredAs(row, draft);
    const day = (value: string): string => (env.time.isToday(value, clock.now()) ? t('observed.fact.today') : env.time.calendarDay(value, clock.now()));
    const stores = row.storeIds.map((id) => env.stores.get(id) ?? String(id));
    const position = positionOf(rows, row.id);

    const actions = (
        <>
            <Button variant="primary" iconEnd="check" onClick={controls.declare} busy={declaring} disabled={ignoring}>
                {declaring ? t('observed.drawer.adding') : t('observed.drawer.add')}
            </Button>
            <Button variant="secondary" onClick={controls.ignoreOne} busy={ignoring} disabled={declaring}>{t('observed.drawer.ignore')}</Button>
            {position === 0 ? null : <span class="cc-observed__position">{t('observed.drawer.position', position, Math.max(total, rows.length))}</span>}
        </>
    );

    return (
        <Drawer
            title={row.name}
            titleStyle="code"
            aside={(
                <span class="cc-observed__drawer-aside">
                    <Badge>{t(KIND_PHRASES[row.kind])}</Badge>
                    {row.suggestion === null ? (
                        <Badge>{t('observed.drawer.unknown')}</Badge>
                    ) : (
                        <Badge variant="override">
                            {row.suggestion.provider === '' ? t('observed.drawer.recognisedPlain') : t('observed.drawer.recognised', row.suggestion.provider)}
                        </Badge>
                    )}
                    {pattern === '' ? null : <span class="cc-observed__pattern">{t('observed.drawer.pattern', pattern)}</span>}
                </span>
            )}
            onClose={controls.closeDrawer}
            actions={actions}
            returnFocusId={rowOpenerId(TABLE_ID, String(row.id))}
        >
            <div class="cc-observed__drawer">
                {sentences !== null && isFlagged(row.flag) ? (
                    <Notice tone="error" role="none">
                        {t(sentences[row.basis], percent)}{' '}
                        {row.host === '' ? t('observed.drawer.flag.own') : t('observed.drawer.flag.host', row.host)}
                    </Notice>
                ) : null}
                <dl class="hui-facts cc-observed__facts">
                    <div class="hui-facts__item">
                        <dt class="hui-facts__label">{t('observed.fact.firstSeen')}</dt>
                        <dd class="hui-facts__value">{day(row.firstSeen)}</dd>
                    </div>
                    <div class="hui-facts__item">
                        <dt class="hui-facts__label">{t('observed.fact.lastSeen')}</dt>
                        <dd class="hui-facts__value">{day(row.lastSeen)}</dd>
                    </div>
                    <div class="hui-facts__item">
                        <dt class="hui-facts__label">{t('observed.fact.inDays')}</dt>
                        <dd class="hui-facts__value">
                            {t('observed.fact.inDaysValue', tn('observed.row.visits', row.sightings), t(SHARE_PHRASES[row.basis], percent))}
                        </dd>
                    </div>
                    <div class="hui-facts__item">
                        <dt class="hui-facts__label">{t('observed.fact.stores')}</dt>
                        <dd class="hui-facts__value">{stores.length === 0 ? t('observed.fact.noStores') : list(stores)}</dd>
                    </div>
                </dl>
                {row.pages.length === 0 ? null : (
                    <div class="cc-observed__pages">
                        <span class="cc-observed__muted">{t('observed.drawer.seenOn')}</span>
                        {row.pages.map((page) => (
                            <Badge key={page.path} variant="code">
                                {page.path} <span class="cc-observed__page-count">{format.number(page.sightings)}</span>
                            </Badge>
                        ))}
                    </div>
                )}
                <p class="cc-observed__set-by">
                    {row.host === '' ? t('observed.drawer.setBy.own') : t('observed.drawer.setBy.host', row.host)}
                </p>

                <div class="cc-observed__form">
                    {drawer.refusal === null ? null : <Notice tone="error" role="alert">{refusalText(drawer.refusal, t)}</Notice>}
                    {drawer.failure === null ? null : (
                        <Notice tone="error" role="alert">
                            {failureText(drawer.failure.failure, t, t(DRAWER_FAILURES[drawer.failure.write]))}
                        </Notice>
                    )}
                    <FieldRow controlId={`${ID}-category`} label={t('observed.field.category')} problems={categoryProblems}>
                        <SelectInput
                            id={`${ID}-category`}
                            value={draft.category}
                            options={categoryOptions}
                            onChange={(category) => controls.editDraft({ category })}
                            invalid={categoryProblems.length > 0}
                            width="full"
                        />
                    </FieldRow>
                    {blockOffered(row) ? (
                        <label class="cc-observed__block">
                            <input
                                type="checkbox"
                                checked={draft.block}
                                onChange={() => controls.editDraft({ block: !draft.block })}
                            />
                            <span>
                                <strong>{t('observed.field.block')}</strong>
                                <span class="cc-observed__block-line">
                                    {t(
                                        'observed.field.blockLine',
                                        row.host,
                                        draft.category === '' ? t('observed.field.blockAnyCategory') : categoryName(env, draft.category),
                                    )}
                                </span>
                            </span>
                        </label>
                    ) : null}
                    <FieldRow controlId={`${ID}-provider`} label={t('observed.field.provider')}>
                        <TextInput
                            id={`${ID}-provider`}
                            value={draft.provider}
                            onInput={(provider) => controls.editDraft({ provider })}
                            placeholder={t('observed.field.providerPlaceholder')}
                            width="full"
                        />
                    </FieldRow>
                    <FieldRow
                        controlId={`${ID}-purpose`}
                        label={t('observed.field.purpose')}
                        origin={(
                            <TextHelpControls
                                help={env.textHelp}
                                action="suggest"
                                state={drawer.help}
                                onAsk={controls.suggest}
                                onDiscard={controls.discardSuggestion}
                                unansweredText={t('observed.help.unanswered')}
                                failedText={t('observed.help.failed')}
                            />
                        )}
                    >
                        <TextArea
                            id={`${ID}-purpose`}
                            value={draft.purpose}
                            onInput={(purpose) => controls.editDraft({ purpose })}
                            rows={2}
                            placeholder={t('observed.field.purposePlaceholder')}
                        />
                    </FieldRow>
                    <FieldRow
                        controlId={`${ID}-kept`}
                        label={t('observed.field.keptFor')}
                        help={keptForFromCatalogue(row, draft) ? t('observed.field.keptForCatalogue') : undefined}
                    >
                        <TextInput
                            id={`${ID}-kept`}
                            value={draft.retention}
                            onInput={(retention) => controls.editDraft({ retention })}
                            width="medium"
                        />
                    </FieldRow>
                </div>
            </div>
        </Drawer>
    );
}
