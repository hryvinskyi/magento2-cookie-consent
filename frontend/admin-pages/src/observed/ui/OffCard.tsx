/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

/**
 * The card the page shows while nothing is collected: what collection does, and *Start collecting* for an admin who
 * may switch it on; an admin who may not is told who can.
 */
import type { JSX } from 'preact';
import { CardState } from '@hryvinskyi/admin-ui';
import { usePage } from '../../shared/ui/page-context.tsx';
import { useObservedEnv } from './observed-env.tsx';

export interface OffCardProps {
    readonly starting: boolean;
    readonly onStart: () => void;
}

export function OffCard({ starting, onStart }: OffCardProps): JSX.Element {
    const { t } = usePage().translator;
    const { permissions } = useObservedEnv();
    return (
        <section class="hui-card cc-observed__off">
            {permissions.startCollecting ? (
                <CardState
                    kind="empty"
                    icon="visibility_off"
                    title={t('observed.off.title')}
                    text={t('observed.off.text')}
                    action={{ label: starting ? t('observed.off.starting') : t('observed.off.start'), onClick: onStart, busy: starting }}
                />
            ) : (
                <CardState
                    kind="empty"
                    icon="visibility_off"
                    title={t('observed.off.title')}
                    text={`${t('observed.off.text')} ${t('observed.off.noPermission')}`}
                />
            )}
        </section>
    );
}
