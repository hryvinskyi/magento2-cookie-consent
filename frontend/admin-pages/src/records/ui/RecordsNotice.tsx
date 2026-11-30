/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

/**
 * The notice under the list, worded from the settings as they stand for the store view picked: how long a record is
 * kept, that it holds no name or e-mail address, what it keeps of the visitor's address — nothing, the address with
 * its last part removed, or that this depends on the store view — that it keeps the browser's user agent, and what the
 * consent id is. *Change in Rules* opens the setup wizard, for an admin who may open it.
 */
import type { JSX } from 'preact';
import { Icon } from '@hryvinskyi/admin-ui';
import { usePage } from '../../shared/ui/page-context.tsx';
import type { NoticeFacts } from '../domain/model.ts';
import { addressOf } from '../domain/records-view.ts';
import { retentionText } from './record-words.ts';
import { ADDRESS_PHRASES } from './wording.ts';

export interface RecordsNoticeProps {
    readonly notice: NoticeFacts;
    /** The store view picked; null for every store view. */
    readonly store: number | null;
    /** The setup wizard; null for an admin who may not open it. */
    readonly rules: string | null;
}

export function RecordsNotice({ notice, store, rules }: RecordsNoticeProps): JSX.Element {
    const { translator } = usePage();
    const { t } = translator;
    const sentences = [
        t('records.notice.kept', retentionText(notice, translator)),
        t(ADDRESS_PHRASES[addressOf(notice, store)]),
        notice.userAgent ? t('records.notice.userAgent') : null,
        t('records.notice.consentId'),
    ].filter((sentence): sentence is string => sentence !== null);

    return (
        <div class="hui-notice hui-notice--muted cc-records__notice">
            <Icon name="schedule" size={20} class="hui-notice__icon" />
            <p class="hui-notice__text">{sentences.join(' ')}</p>
            {rules === null ? null : (
                <a class="hui-button hui-button--link hui-button--anchor hui-notice__action" href={rules}>
                    {t('records.notice.rules')}
                    <Icon name="arrow_forward" size={14} />
                </a>
            )}
        </div>
    );
}
