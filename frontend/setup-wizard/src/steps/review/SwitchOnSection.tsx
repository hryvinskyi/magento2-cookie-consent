/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

/**
 * The review's "Switch on" card: whether visitors see the banner once saved, at the scope the wizard works on and
 * nowhere else. The switch is held at the default scope, per website and per store view: the card names the scope the
 * choice is for, and the scopes below it that set their own value are named with the value they keep. Choosing edits
 * the banner's switch, which is saved after everything else. Switching on while no store view's check finished, or
 * while one's last finished check failed, shows a warning that leads to the check; the warning holds nothing back.
 */
import type { ComponentType, JSX } from 'preact';
import {
    Card,
    Notice,
    RadioCards,
    useChangeCount,
    isScopeId,
    DEFAULT_SCOPE,
    useDraftItem,
    useEditLock,
    useScope,
    useStepNavigation,
    useT,
    type Scope,
    type ScopeTree,
    type Translator,
} from '@hryvinskyi/admin-setup-wizard';
import { choiceAt, keepingTheirOwn } from '../../domain/live-switch.ts';
import { SWITCH_ON_WARNINGS, switchOnWarning } from '../../domain/switch-on-warning.ts';
import type { ConsentPlugin } from '../shared/plugin.ts';
import { useSaveWatch } from '../shared/use-save-watch.ts';
import { CHECK_STEP } from '../step-ids.ts';

const ON = 'on';
const OFF = 'off';

/** The line under the card's title: the scope the choice is for. */
const reachLine = (t: Translator['t'], scope: Scope): string =>
    (scope.id === DEFAULT_SCOPE
        ? t('cookie_consent.switch_on.subtitle')
        : t('cookie_consent.switch_on.subtitle.scope', scope.name));

/** Whether a scope sits below another one of the tree. */
const isBelow = (tree: ScopeTree, above: Scope) => (id: string): boolean =>
    id !== above.id && isScopeId(id) && tree.has(id) && tree.chain(id).includes(above.id);

export function createSwitchOnSection(plugin: ConsentPlugin): ComponentType {
    const sources = [plugin.checks.subscribe];
    return function SwitchOnSection(): JSX.Element {
        useChangeCount(sources);
        useSaveWatch(plugin.checks);
        const live = useDraftItem(plugin.live);
        const check = useDraftItem(plugin.check);
        const navigation = useStepNavigation();
        const locked = useEditLock();
        const { t } = useT();
        const { scope, tree } = useScope();
        const target: string = scope.id;
        const warning = switchOnWarning(live.state, plugin.checks.lastFinished(check.state.runs));
        const checkStep = navigation.steps.find((view) => view.step.id === CHECK_STEP);
        const own = keepingTheirOwn(live.state, isBelow(tree, scope));

        return (
            <Card icon="rocket_launch" title={t('cookie_consent.switch_on.title')}>
                <p class="hui-muted" data-role="switch-on-reach">{reachLine(t, scope)}</p>
                <RadioCards
                    name="cookie-consent-switch-on"
                    label={t('cookie_consent.switch_on.title')}
                    value={choiceAt(live.state, target) ? ON : OFF}
                    disabled={locked}
                    direction="row"
                    options={[
                        {
                            value: OFF,
                            icon: 'visibility_off',
                            label: t('cookie_consent.switch_on.off.label'),
                            description: t('cookie_consent.switch_on.off.description'),
                        },
                        {
                            value: ON,
                            icon: 'visibility',
                            label: t('cookie_consent.switch_on.on.label'),
                            description: t('cookie_consent.switch_on.on.description'),
                        },
                    ]}
                    onChange={(value) => {
                        live.edit({ type: 'choose', on: value === ON, target });
                    }}
                />
                {warning === null ? null : (
                    <span data-role="switch-on-warning" data-warning={warning}>
                        <Notice
                            tone="warning"
                            action={checkStep === undefined
                                ? undefined
                                : { label: t('cookie_consent.switch_on.to_check'), onClick: () => navigation.visit(CHECK_STEP) }}
                        >
                            {t(SWITCH_ON_WARNINGS[warning], checkStep?.number ?? '')}
                        </Notice>
                    </span>
                )}
                {own.map((below) => (
                    <p key={below.id} class="hui-muted" data-role="keeps-own">
                        {t(
                            'cookie_consent.switch_on.own',
                            below.name,
                            t(below.value ? 'cookie_consent.switch_on.own.on' : 'cookie_consent.switch_on.own.off'),
                        )}
                    </p>
                ))}
            </Card>
        );
    };
}
