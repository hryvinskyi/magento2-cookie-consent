/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

/**
 * One record in the drawer: the choice with its glyph and word and when it was made, on the admin's clock with its
 * offset; a line when it was made in test mode; each category of the record's snapshot as allowed, not allowed or
 * always on; the facts — where it was made, the page, the store view and its locale, the revision and since when it
 * is in force, when the visitor is asked again, when the record is deleted; what the visitor was shown; and the
 * history of the id, oldest first, this record last.
 *
 * Every text of the snapshot and every page path is printed as text.
 */
import type { JSX } from 'preact';
import { Icon } from '@hryvinskyi/admin-ui';
import { usePage } from '../../shared/ui/page-context.tsx';
import type { CategoryState, RecordDetail, RecordRow, Shown } from '../domain/model.ts';
import { allowedText, storeName, whenText, whereText } from './record-words.ts';
import { useRecordsEnv } from './records-context.tsx';
import { ASK_AGAIN_PHRASES, METHOD_ICONS, METHOD_PHRASES, SOURCE_PHRASES } from './wording.ts';

type CategoryLook = 'alwaysOn' | 'allowed' | 'notAllowed';

const CATEGORY_LOOKS = {
    alwaysOn: { phrase: 'records.category.alwaysOn', icon: 'lock', filled: false },
    allowed: { phrase: 'records.category.allowed', icon: 'check_circle', filled: true },
    notAllowed: { phrase: 'records.category.notAllowed', icon: 'block', filled: false },
} as const satisfies Record<CategoryLook, { readonly phrase: string; readonly icon: string; readonly filled: boolean }>;

/** An essential category is always on, whatever the visitor chose. */
const lookOf = (category: CategoryState): CategoryLook =>
    category.essential ? 'alwaysOn' : (category.allowed ? 'allowed' : 'notAllowed');

function CategoryRow({ category }: { readonly category: CategoryState }): JSX.Element {
    const { t } = usePage().translator;
    const state = lookOf(category);
    const look = CATEGORY_LOOKS[state];
    return (
        <li class="cc-records__category" data-state={state}>
            <span class="cc-records__category-name">{category.name === '' ? category.code : category.name}</span>
            <span class="cc-records__category-state">
                <Icon name={look.icon} size={16} filled={look.filled} />
                {t(look.phrase)}
            </span>
        </li>
    );
}

/** The choice of a history entry: "Accept all", or "Own choice: Preferences, Statistics". */
function choiceText(row: RecordRow, translator: ReturnType<typeof usePage>['translator']): string {
    const word = translator.t(METHOD_PHRASES[row.method]);
    return row.method === 'custom' ? translator.t('records.history.own', word, allowedText(row, translator)) : word;
}

function ShownPart({ shown, revision }: { readonly shown: Shown; readonly revision: number }): JSX.Element {
    const { translator } = usePage();
    const { t, tn } = translator;
    const declaration = shown.hasDeclaration
        ? t('records.shown.declaration', tn('records.shown.trackers', shown.trackers), tn('records.shown.categories', shown.categories))
        : null;
    const body = (): JSX.Element => {
        if (!shown.hasWording) {
            return <p class="cc-records__shown-note">{t('records.shown.noWording')}</p>;
        }
        if (shown.signalNotice) {
            return (
                <>
                    <p class="cc-records__shown-title">{t('records.shown.signal')}</p>
                    <p class="cc-records__shown-message">{shown.message}</p>
                    <p class="cc-records__shown-note">
                        {t('records.shown.buttons', translator.list([t('records.shown.signalOk'), t('records.shown.signalChange')]))}
                    </p>
                </>
            );
        }
        return (
            <>
                <p class="cc-records__shown-title">{shown.title}</p>
                <p class="cc-records__shown-message">{shown.message}</p>
                {shown.buttons.length === 0 ? null : <p class="cc-records__shown-note">{t('records.shown.buttons', translator.list(shown.buttons))}</p>}
            </>
        );
    };
    return (
        <details class="hui-disclosure hui-disclosure--boxed cc-records__shown">
            <summary class="hui-disclosure__summary">
                {t('records.shown.title')}
                <span class="cc-records__shown-revision">{t('records.shown.revision', translator.n(revision))}</span>
            </summary>
            <div class="hui-disclosure__body cc-records__shown-body">
                {body()}
                {declaration === null ? null : <p class="cc-records__shown-note">{declaration}</p>}
            </div>
        </details>
    );
}

function History({ history }: { readonly history: readonly RecordRow[] }): JSX.Element | null {
    const { translator } = usePage();
    const { t } = translator;
    const { time } = useRecordsEnv();
    if (history.length < 2) {
        return null;
    }
    return (
        <section class="cc-records__history" aria-labelledby="cc-records-history">
            <h3 class="cc-records__history-title" id="cc-records-history">{t('records.history.title')}</h3>
            <ol class="cc-records__timeline">
                {history.map((row, index) => (
                    <li key={row.consentId} class="cc-records__step" aria-current={index === history.length - 1 ? 'step' : undefined}>
                        <span class="cc-records__step-choice">{choiceText(row, translator)}</span>
                        <span class="cc-records__step-detail">
                            {t('records.history.detail', time.long(row.decidedAt), whereText(row, t), translator.n(row.revision))}
                        </span>
                    </li>
                ))}
            </ol>
        </section>
    );
}

export function RecordView({ detail }: { readonly detail: RecordDetail }): JSX.Element {
    const { translator } = usePage();
    const { t } = translator;
    const { time, stores } = useRecordsEnv();
    const record = detail.record;
    const store = stores.get(record.storeId);
    const askAgain = t(ASK_AGAIN_PHRASES[detail.askAgain], detail.askAgainAt === null ? '' : time.day(detail.askAgainAt));
    const facts: readonly (readonly [string, string])[] = [
        ['records.fact.source', record.method === 'gpc' ? t('records.fact.signalSource') : t(SOURCE_PHRASES[record.source])],
        ['records.fact.page', record.page === '' ? t('records.fact.noPage') : record.page],
        ['records.fact.store', store === undefined ? storeName(record.storeId, stores, t) : t('records.fact.storeLocale', store.name, store.locale)],
        [
            'records.fact.revision',
            detail.revisionRaisedAt === null
                ? translator.n(record.revision)
                : t('records.fact.revisionSince', translator.n(record.revision), time.day(detail.revisionRaisedAt)),
        ],
        ['records.fact.askAgain', askAgain],
        ['records.fact.deleted', t('records.deleted.on', time.day(detail.deletedAt))],
    ];

    return (
        <div class="cc-records__record">
            <div class="cc-records__choice">
                <span class="cc-records__choice-tile"><Icon name={METHOD_ICONS[record.method]} size={22} /></span>
                <span class="cc-records__choice-words">
                    <span class="cc-records__choice-word">{t(METHOD_PHRASES[record.method])}</span>
                    <span class="cc-records__choice-when">{whenText(record.method, record.decidedAt, time, t)}</span>
                </span>
            </div>
            {record.test ? <p class="cc-records__test-line">{t('records.test.line')}</p> : null}
            {detail.hasSnapshot ? (
                <ul class="cc-records__categories">
                    {detail.categories.map((category) => <CategoryRow key={category.code} category={category} />)}
                </ul>
            ) : (
                <p class="cc-records__shown-note">{t('records.category.none')}</p>
            )}
            <dl class="cc-records__facts">
                {facts.map(([label, value]) => (
                    <div key={label} class="cc-records__fact">
                        <dt>{t(label)}</dt>
                        <dd>{value}</dd>
                    </div>
                ))}
            </dl>
            <ShownPart shown={detail.shown} revision={record.revision} />
            <History history={detail.history} />
        </div>
    );
}
