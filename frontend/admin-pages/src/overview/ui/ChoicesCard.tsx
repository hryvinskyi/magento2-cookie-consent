/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

/**
 * The Choices card: the period switch in its head, and under it the numbers, skeletons while they load, the
 * failure with *Try again*, or the line that says why there are none yet.
 */
import type { JSX } from 'preact';
import { CardState, SegmentedControl, type Translator } from '@hryvinskyi/admin-ui';
import { canRetry, failureText } from '../../shared/failure.ts';
import { CardFrame } from '../../shared/ui/CardFrame.tsx';
import { usePage } from '../../shared/ui/page-context.tsx';
import type { RemoteKind, Remote } from '../application/overview-state.ts';
import { PERIODS, type Choices, type Period, type Status } from '../domain/model.ts';
import { basisWords, choicesBody, PERIOD_NAMES, type ChoicesBody, type ChoicesBodyKind } from '../domain/overview-view.ts';
import { ChoicesNumbers } from './ChoicesNumbers.tsx';

export interface ChoicesCardProps {
    readonly choices: Remote<Choices>;
    readonly period: Period;
    readonly status: Status;
    readonly settings: string | null;
    readonly onPeriod: (period: Period) => void;
    readonly onRetry: () => void;
}

interface Drawn {
    readonly subtitle: string;
    readonly body: JSX.Element;
}

interface CardContext {
    readonly t: Translator['t'];
    readonly tn: Translator['tn'];
    readonly props: ChoicesCardProps;
}

type LoadedBodies = { [K in ChoicesBodyKind]: (body: ChoicesBody<K>, choices: Choices, context: CardContext) => Drawn };

const LOADED: LoadedBodies = {
    numbers: (_body, choices, { t, tn, props }) => ({
        subtitle: tn(basisWords(choices.basis).subtitle, choices.split.total, t(PERIOD_NAMES[choices.days].within)),
        body: <ChoicesNumbers choices={choices} settings={props.settings} />,
    }),
    collecting: (_body, _choices, { t }) => ({
        subtitle: t('overview.choices.nothingYet'),
        body: (
            <CardState
                kind="empty"
                icon="hourglass_empty"
                title={t('overview.choices.collectingTitle')}
                text={t('overview.choices.collectingText')}
            />
        ),
    }),
    none: (_body, _choices, { t }) => ({
        subtitle: t('overview.choices.bannerOff'),
        body: (
            <CardState
                kind="empty"
                icon="visibility_off"
                title={t('overview.choices.noneTitle')}
                text={t('overview.choices.noneText')}
            />
        ),
    }),
};

function loadedBody<K extends ChoicesBodyKind>(body: ChoicesBody<K>, choices: Choices, context: CardContext): Drawn {
    return LOADED[body.kind](body, choices, context);
}

type RemoteBodies = { [K in RemoteKind]: (remote: Remote<Choices, K>, context: CardContext) => Drawn };

const REMOTE: RemoteBodies = {
    loading: (_remote, { t }) => ({
        subtitle: t('overview.choices.loading'),
        body: (
            <div class="cc-overview__skeleton" aria-hidden="true">
                <span class="cc-overview__bone cc-overview__bone--bar" />
                <span class="cc-overview__bones">
                    <span class="cc-overview__bone" />
                    <span class="cc-overview__bone" />
                    <span class="cc-overview__bone" />
                    <span class="cc-overview__bone" />
                </span>
                <span class="cc-overview__bone cc-overview__bone--chart" />
            </div>
        ),
    }),
    failed: (remote, { t, props }) => ({
        subtitle: t('overview.choices.unavailable'),
        body: (
            <CardState
                kind="failed"
                title={t('overview.choices.failedTitle')}
                text={failureText(remote.failure, t, t('overview.choices.failedText'))}
                action={canRetry(remote.failure) ? { label: t('overview.retry'), onClick: props.onRetry } : undefined}
            />
        ),
    }),
    loaded: (remote, context) => loadedBody(choicesBody(context.props.status, remote.value), remote.value, context),
};

function remoteBody<K extends RemoteKind>(remote: Remote<Choices, K>, context: CardContext): Drawn {
    return REMOTE[remote.kind](remote, context);
}

export function ChoicesCard(props: ChoicesCardProps): JSX.Element {
    const { t, tn } = usePage().translator;
    const drawn = remoteBody(props.choices, { t, tn, props });
    const choose = (value: string): void => {
        const period = PERIODS.find((offered) => String(offered) === value);
        if (period !== undefined) {
            props.onPeriod(period);
        }
    };
    return (
        <CardFrame
            icon="checklist"
            title={t('overview.choices.title')}
            subtitle={drawn.subtitle}
            busy={props.choices.kind === 'loading'}
            aside={(
                <SegmentedControl
                    label={t('overview.choices.period')}
                    value={String(props.period)}
                    options={PERIODS.map((period) => ({ value: String(period), label: t(PERIOD_NAMES[period].name) }))}
                    onChange={choose}
                />
            )}
        >
            {drawn.body}
        </CardFrame>
    );
}
