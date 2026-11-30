/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

/**
 * One setting inside a card. The card's head says where the card's values come from and carries its override and
 * inherit actions, so a field shows no origin line of its own — unless the setting cannot be set at this scope at
 * all (it is kept at a wider scope, or the deployment fixes it), which the field then says itself.
 *
 * The control is the caller's, handed its id, whether it can be changed now, and the description ids.
 */
import type { ComponentChildren, JSX } from 'preact';
import { describedBy, FieldRow } from '@hryvinskyi/admin-ui';
import {
    OriginLine,
    settingControlId,
    useEditLock,
    type SettingBinding,
} from '@hryvinskyi/admin-setup-wizard';

export interface CardControl {
    readonly id: string;
    readonly disabled: boolean;
    readonly invalid: boolean;
    readonly describedBy: string | undefined;
    readonly onBlur: () => void;
}

export interface CardFieldProps {
    readonly setting: SettingBinding;
    /** Translated; the setting's own label when left out. */
    readonly label?: string | undefined;
    /** Translated. */
    readonly help?: string | undefined;
    /** Translated problems to show under the control. */
    readonly problems?: readonly string[] | undefined;
    /** A control that names itself (a radio group) gets a caption instead of a `<label for>`. */
    readonly labelFor?: boolean | undefined;
    readonly children: (control: CardControl) => ComponentChildren;
}

export function CardField({ setting, label, help, problems = [], labelFor, children }: CardFieldProps): JSX.Element {
    const locked = useEditLock();
    const id = settingControlId(setting.definition.key);
    const elsewhere = !setting.withinReach || setting.lock !== null;
    return (
        <FieldRow
            controlId={id}
            label={label ?? setting.definition.label}
            help={help}
            problems={problems}
            labelFor={labelFor}
            origin={elsewhere ? <OriginLine origin={setting.origin} /> : undefined}
        >
            {children({
                id,
                disabled: locked || !setting.editable,
                invalid: problems.length > 0,
                describedBy: describedBy(id, { help: help !== undefined, error: problems.length > 0 }),
                onBlur: setting.touch,
            })}
        </FieldRow>
    );
}
