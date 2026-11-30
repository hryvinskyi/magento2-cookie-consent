/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

/**
 * The consent revision under the Rules card: "Revision N, since <date>" with "Ask everyone again", or, once asked,
 * "Revision N+1 after saving …" with "Undo". The revision is one for the whole shop, so away from the default scope
 * the action is unavailable, and the notice says why.
 */
import type { JSX } from 'preact';
import { useKit } from '@hryvinskyi/admin-ui';
import {
    Button,
    DEFAULT_SCOPE,
    Notice,
    useDraftItem,
    useEditLock,
    useScope,
    useT,
    type RegisteredDraftItem,
} from '@hryvinskyi/admin-setup-wizard';
import type { RevisionEdit, RevisionState } from '../../items/revision.ts';
import { revisionDate } from './revision-date.ts';

export function RevisionNotice({ item }: { readonly item: RegisteredDraftItem<RevisionState, RevisionEdit> }): JSX.Element {
    const revision = useDraftItem(item);
    const { scope } = useScope();
    const locked = useEditLock();
    const { locale } = useKit();
    const t = useT();
    const { current, since, raise } = revision.state;
    const atDefault = scope.id === DEFAULT_SCOPE;
    const date = revisionDate(since, locale);
    const text = raise
        ? t.t('cookie_consent.rules.revision.pending', t.n(current + 1))
        : date === null
            ? t.t('cookie_consent.rules.revision.current_undated', t.n(current))
            : t.t('cookie_consent.rules.revision.current', t.n(current), date);
    return (
        <Notice tone={raise ? 'warning' : 'info'} icon={raise ? 'warning' : 'refresh'}>
            <span data-role="revision" style={{ display: 'flex', flexDirection: 'column', gap: '8px', alignItems: 'flex-start' }}>
                <span>{text}</span>
                {atDefault ? null : <span class="hui-muted">{t.t('cookie_consent.rules.revision.default_only')}</span>}
                <Button
                    variant="tertiary"
                    disabled={!atDefault || locked}
                    onClick={() => revision.edit(raise ? 'undo' : 'raise')}
                >
                    {t.t(raise ? 'cookie_consent.rules.revision.undo' : 'cookie_consent.rules.revision.raise')}
                </Button>
            </span>
        </Notice>
    );
}
