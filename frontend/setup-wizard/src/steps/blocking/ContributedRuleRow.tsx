/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

/**
 * A row another module contributes to the Blocking card, drawn by how it may be changed:
 *
 * - editable: the switch and the category select edit the module's two settings through the wizard's own setting
 *   bindings, at the default scope — so inheritance, locks and the review are the wizard's. While a setting holds no
 *   value of its own, its control shows the fallback setting's; a change writes the row's own setting. The row's off
 *   note shows while it is off.
 * - managed: another module loads its tags and tells them the choice — the link glyph, a fixed badge with that
 *   module's label, its note, and no control.
 * - switched off: one of the module's own switches is off — "Switched off in Advanced settings", and no control.
 *
 * An editable row whose settings the page does not hold is shown without controls, and the page's log says so.
 */
import type { JSX } from 'preact';
import { useEffect } from 'preact/hooks';
import {
    Badge,
    Notice,
    parseSettingKey,
    SelectInput,
    Switch,
    textOf,
    useFaultLog,
    useSetting,
    useT,
    useWizard,
    type SelectOption,
    type SettingKey,
} from '@hryvinskyi/admin-setup-wizard';
import { isHeldBack, shownValue, type ContributedRow, type RowAccess, type RowAccessKind } from '../../domain/contributed-row.ts';
import { withValue } from '../shared/category-options.ts';
import { settingText } from './contributed-values.ts';
import { kindIcon, KindBadge } from './RuleRows.tsx';
import { RuleFrame } from './RuleFrame.tsx';

export interface ContributedRuleRowProps {
    readonly row: ContributedRow;
    readonly options: readonly SelectOption[];
    readonly disabled: boolean;
}

interface AccessProps<K extends RowAccessKind> extends ContributedRuleRowProps {
    readonly access: RowAccess<K>;
}

interface BoundProps extends ContributedRuleRowProps {
    readonly switchKey: SettingKey;
    readonly categoryKey: SettingKey;
}

function BoundRow({ row, options, disabled, switchKey, categoryKey }: BoundProps): JSX.Element {
    const { view } = useWizard();
    const { t } = useT();
    const switchSetting = useSetting(switchKey);
    const categorySetting = useSetting(categoryKey);
    const held = isHeldBack(row, shownValue(textOf(switchSetting.value), settingText(view, row.switchFallback)));
    const category = shownValue(textOf(categorySetting.value), settingText(view, row.categoryFallback));
    return (
        <RuleFrame
            id={`source:${row.source}`}
            icon={kindIcon(row.kind)}
            title={row.title}
            badges={<KindBadge kind={row.kind} />}
            addresses={row.addresses}
            meta={row.provider}
            status={row.reason}
            muted={!held}
            note={!held && row.offNote !== '' ? <span data-role="off-note" class="hui-muted" style={{ fontSize: '12px' }}>{row.offNote}</span> : null}
            controls={(
                <>
                    <SelectInput
                        value={category}
                        options={withValue(options, category)}
                        label={t('cookie_consent.blocking.waits_for', row.title)}
                        disabled={disabled || !categorySetting.editable}
                        compact
                        onChange={(next) => categorySetting.set(next)}
                    />
                    <Switch
                        size="small"
                        checked={held}
                        label={row.title}
                        disabled={disabled || !switchSetting.editable}
                        onChange={(on) => switchSetting.set(on ? row.onValue : row.offValue)}
                    />
                </>
            )}
        />
    );
}

function UnboundRow({ row }: ContributedRuleRowProps): JSX.Element {
    const log = useFaultLog();
    useEffect(() => {
        log.report(`The contributed blocking row ${row.source} names settings the page does not hold; it is shown without controls`, row);
    }, [log, row]);
    return (
        <RuleFrame
            id={`source:${row.source}`}
            icon={kindIcon(row.kind)}
            title={row.title}
            badges={<KindBadge kind={row.kind} />}
            addresses={row.addresses}
            meta={row.provider}
            status={row.reason}
            muted
        />
    );
}

function EditableRow(props: AccessProps<'editable'>): JSX.Element {
    const { view } = useWizard();
    const held = (key: string): SettingKey | null => {
        const parsed = parseSettingKey(key);
        return parsed !== null && view.definition(parsed) !== undefined ? parsed : null;
    };
    const switchKey = held(props.row.switchSetting);
    const categoryKey = held(props.row.categorySetting);
    return switchKey === null || categoryKey === null
        ? <UnboundRow {...props} />
        : <BoundRow {...props} switchKey={switchKey} categoryKey={categoryKey} />;
}

function ManagedRow({ row, access }: AccessProps<'managed'>): JSX.Element {
    return (
        <RuleFrame
            id={`source:${row.source}`}
            icon="link"
            title={row.title}
            badges={<KindBadge kind={row.kind} />}
            addresses={row.addresses}
            meta={access.note}
            status={row.reason}
            muted={false}
            controls={<Badge variant="fixed" icon="link">{access.by}</Badge>}
        />
    );
}

function SwitchedOffRow({ row }: AccessProps<'switchedOff'>): JSX.Element {
    const { t } = useT();
    return (
        <RuleFrame
            id={`source:${row.source}`}
            icon={kindIcon(row.kind)}
            title={row.title}
            badges={<KindBadge kind={row.kind} />}
            addresses={row.addresses}
            meta={row.provider}
            status={row.reason}
            muted
            note={<Notice tone="info" muted icon="block">{t('cookie_consent.blocking.switched_off')}</Notice>}
        />
    );
}

const ROWS: { readonly [K in RowAccessKind]: (props: AccessProps<K>) => JSX.Element } = {
    editable: EditableRow,
    managed: ManagedRow,
    switchedOff: SwitchedOffRow,
};

function drawRow<K extends RowAccessKind>(props: ContributedRuleRowProps, access: RowAccess<K>): JSX.Element {
    const Row: (props: AccessProps<K>) => JSX.Element = ROWS[access.kind];
    return <Row {...props} access={access} />;
}

export function ContributedRuleRow(props: ContributedRuleRowProps): JSX.Element {
    return drawRow(props, props.row.access);
}
