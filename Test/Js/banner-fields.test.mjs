/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */
// @ts-check

/*
 * The configuration page's banner field logic, loaded as the admin's module loader runs it — a module that hands its
 * factory to `define` — with a form validator that notes the checks it is given, on a form like the page's: the
 * accent colour's row shows only while the colour is in use, a look sets the corners to its own shape at this scope,
 * and the three checks answer as the settings' own checks on save do.
 */
import assert from 'node:assert/strict';
import { readFileSync } from 'node:fs';
import { afterEach, describe, it } from 'node:test';
import { fileURLToPath } from 'node:url';
import vm from 'node:vm';
import { Window } from 'happy-dom';

const ID = 'hryvinskyi_cookie_consent_';

/**
 * @typedef {object} Check
 * @property {(value: unknown) => boolean} check
 * @property {string} message
 */

/**
 * @typedef {object} FieldLogic
 * @property {(raw: unknown, element: unknown) => void} init what the loader calls
 * @property {(look: string, buttons: string) => boolean} accentInUse
 * @property {Map<string, Check>} checks what was added to the validator, by name
 * @property {readonly string[]} dependencies what the module asked the loader for
 */

/**
 * The field logic, its factory called by a stand-in loader with a validator that notes each check and a translation
 * that answers the phrase
 *
 * @returns {FieldLogic}
 */
function fieldLogic() {
    const file = fileURLToPath(new URL('../../view/adminhtml/web/js/config/banner-fields.js', import.meta.url));
    /** @type {Map<string, Check>} */
    const checks = new Map();
    /** @type {unknown} */
    let exported = null;
    /** @type {readonly string[]} */
    let dependencies = [];
    const validator = {
        addMethod: function (/** @type {string} */ name, /** @type {(value: unknown) => boolean} */ check,
            /** @type {string} */ message) {
            checks.set(name, { check: check, message: message });
        }
    };
    vm.runInNewContext(readFileSync(file, 'utf8'), {
        console: console,
        define: function (/** @type {readonly string[]} */ deps, /** @type {Function} */ factory) {
            dependencies = deps;
            exported = Reflect.apply(factory, undefined, [{ validator: validator }, function (/** @type {string} */ text) {
                return text;
            }]);
        }
    }, { filename: file });
    if (typeof exported !== 'function') {
        throw new TypeError('The field logic hands the loader no function');
    }
    const init = exported;
    const accentInUse = Reflect.get(init, 'accentInUse');
    if (typeof accentInUse !== 'function') {
        throw new TypeError('The field logic exports no accentInUse');
    }

    return {
        init: function (raw, element) {
            Reflect.apply(init, undefined, [raw, element]);
        },
        accentInUse: function (look, buttons) {
            return Reflect.apply(accentInUse, undefined, [look, buttons]) === true;
        },
        checks: checks,
        dependencies: dependencies
    };
}

/** @type {Window[]} */
const windows = [];

afterEach(async function () {
    while (windows.length > 0) {
        await windows.pop()?.happyDOM.close();
    }
});

/**
 * A form row holding a select, with its "Use …" box when the scope has one
 *
 * @param {string} name
 * @param {readonly string[]} values
 * @param {string} selected
 * @param {boolean | null} inherit whether the box is ticked; null for no box
 * @returns {string}
 */
function selectRow(name, values, selected, inherit) {
    const id = ID + 'banner_' + name;

    return '<tr id="row_' + id + '"><td><select id="' + id + '"' + (inherit === true ? ' disabled' : '') + '>'
        + values.map(function (value) {
            return '<option value="' + value + '"' + (value === selected ? ' selected' : '') + '>' + value + '</option>';
        }).join('') + '</select></td>'
        + (inherit === null ? '' : '<td><input type="checkbox" id="' + id + '_inherit"' + (inherit ? ' checked' : '')
            + '></td>')
        + '</tr>';
}

/**
 * A configuration page with the Banner fields, at a scope with "Use …" boxes on corners and the accent
 *
 * @param {{look: string, buttons: string, accentInherited?: boolean}} values
 * @returns {Window}
 */
function form(values) {
    const win = new Window({ url: 'https://admin.example/admin/system_config/' });
    windows.push(win);
    const accent = ID + 'banner_accent';
    win.document.body.innerHTML = '<form><div id="hryvinskyi-cookie-consent-preview"></div><table>'
        + selectRow('look', ['ink', 'contrast', 'paper'], values.look, null)
        + selectRow('buttons', ['ink', 'own'], values.buttons, null)
        + selectRow('corners', ['square', 'soft', 'round'], 'square', true)
        + '<tr id="row_' + accent + '"><td><input id="' + accent + '" value="#8c4a2b"'
        + (values.accentInherited === true ? ' disabled' : '') + '></td>'
        + '<td><input type="checkbox" id="' + accent + '_inherit"' + (values.accentInherited === true ? ' checked' : '')
        + '></td></tr>'
        + '<tr><td><input id="' + ID + 'general_revision" value="4"></td></tr>'
        + '<tr><td><input id="' + ID + 'banner_z_index" value="900"></td></tr>'
        + '</table></form>';
    control(win, ID + 'banner_look').value = values.look;
    control(win, ID + 'banner_buttons').value = values.buttons;

    return win;
}

const CONFIG = Object.freeze({
    revision: 4,
    fields: {
        revision: ID + 'general_revision',
        look: ID + 'banner_look',
        buttons: ID + 'banner_buttons',
        corners: ID + 'banner_corners',
        accent: ID + 'banner_accent',
        zIndex: ID + 'banner_z_index'
    },
    lookCorners: { ink: 'soft', contrast: 'round', paper: 'round' }
});

/**
 * Starts the field logic on the page's preview element
 *
 * @param {Window} win
 * @returns {FieldLogic}
 */
function started(win) {
    const logic = fieldLogic();
    logic.init(CONFIG, win.document.getElementById('hryvinskyi-cookie-consent-preview'));

    return logic;
}

/**
 * @param {Window} win
 * @param {string} id
 * @returns {import('happy-dom').HTMLInputElement | import('happy-dom').HTMLSelectElement}
 */
function control(win, id) {
    const element = win.document.getElementById(id);
    assert.ok(element instanceof win.HTMLInputElement || element instanceof win.HTMLSelectElement, id);

    return element;
}

/**
 * Whether the accent colour's row is shown, and whether its field and its box are enabled
 *
 * @param {Window} win
 * @returns {{shown: boolean, field: boolean, box: boolean}}
 */
function accentState(win) {
    const row = win.document.getElementById('row_' + ID + 'banner_accent');
    assert.ok(row instanceof win.HTMLElement);

    return {
        shown: row.style.getPropertyValue('display') !== 'none',
        field: !control(win, ID + 'banner_accent').disabled,
        box: !control(win, ID + 'banner_accent_inherit').disabled
    };
}

/**
 * Chooses a value of a select as a person does
 *
 * @param {Window} win
 * @param {string} name
 * @param {string} value
 * @returns {void}
 */
function choose(win, name, value) {
    const select = control(win, ID + 'banner_' + name);
    select.value = value;
    select.dispatchEvent(new win.Event('change', { bubbles: true }));
}

describe('the banner field logic', function () {
    it('asks the loader for the platform\'s jQuery, translation and validation', function () {
        assert.deepEqual([...fieldLogic().dependencies], ['jquery', 'mage/translate', 'mage/validation']);
    });

    it('uses the accent colour for Paper, and for Ink with "Your colour" only', function () {
        const logic = fieldLogic();

        assert.equal(logic.accentInUse('paper', 'ink'), true);
        assert.equal(logic.accentInUse('ink', 'own'), true);
        assert.equal(logic.accentInUse('ink', 'ink'), false);
        assert.equal(logic.accentInUse('contrast', 'own'), false);
        assert.equal(logic.accentInUse('neon', 'own'), false);
    });

    it('shows the accent row while the colour is in use, and hides and disables it otherwise', function () {
        const win = form({ look: 'ink', buttons: 'ink' });
        started(win);
        assert.deepEqual(accentState(win), { shown: false, field: false, box: false });
        assert.ok(control(win, ID + 'banner_accent').classList.contains('ignore-validate'));

        choose(win, 'buttons', 'own');
        assert.deepEqual(accentState(win), { shown: true, field: true, box: true });
        assert.equal(control(win, ID + 'banner_accent').classList.contains('ignore-validate'), false);

        choose(win, 'look', 'contrast');
        assert.deepEqual(accentState(win), { shown: false, field: false, box: false });

        choose(win, 'look', 'paper');
        assert.deepEqual(accentState(win), { shown: true, field: true, box: true });
    });

    it('keeps an inherited accent locked while its row shows', function () {
        const win = form({ look: 'paper', buttons: 'ink', accentInherited: true });
        started(win);

        assert.deepEqual(accentState(win), { shown: true, field: false, box: true });
    });

    it('sets the corners to the chosen look\'s own shape, at this scope, and tells the form', function () {
        const win = form({ look: 'ink', buttons: 'ink' });
        started(win);
        const corners = control(win, ID + 'banner_corners');
        /** @type {string[]} */
        const heard = [];
        corners.addEventListener('change', function () {
            heard.push(corners.value);
        });

        choose(win, 'look', 'contrast');
        assert.equal(corners.value, 'round');
        assert.equal(corners.disabled, false);
        const inherit = control(win, ID + 'banner_corners_inherit');
        assert.ok(inherit instanceof win.HTMLInputElement);
        assert.equal(inherit.checked, false);

        choose(win, 'look', 'ink');
        assert.equal(corners.value, 'soft');
        assert.deepEqual(heard, ['round', 'soft']);
    });

    it('adds the three checks to the form\'s validator, answering as the settings\' own checks do', function () {
        const win = form({ look: 'paper', buttons: 'ink' });
        const logic = started(win);
        const revision = logic.checks.get('hryvinskyi-cc-revision');
        const colour = logic.checks.get('hryvinskyi-cc-colour');
        const level = logic.checks.get('hryvinskyi-cc-level');
        assert.ok(revision !== undefined && colour !== undefined && level !== undefined);

        assert.deepEqual(['3', '4', ' 5 ', '4.5', 'x', ''].map(revision.check),
            [false, true, true, false, false, false]);
        assert.equal(revision.message, 'The revision can only go up. It is 4 now.');
        assert.deepEqual(['#8c4a2b', '#ABCDEF', 'brown', '#abc', '8c4a2b'].map(colour.check),
            [true, true, false, false, false]);
        assert.equal(colour.message, 'Use a six-digit colour such as #8c4a2b.');
        assert.deepEqual(['0', '900', '2147483647', '2147483648', '-1', '9.5', 'z'].map(level.check),
            [true, true, true, false, false, false, false]);
        assert.equal(level.message, 'Enter a whole number.');
    });

    it('leaves the page alone for a config it does not read', function () {
        const win = form({ look: 'ink', buttons: 'ink' });
        const logic = fieldLogic();
        const original = console.error;
        console.error = function () {};
        try {
            logic.init({ revision: 4 }, win.document.getElementById('hryvinskyi-cookie-consent-preview'));
        } finally {
            console.error = original;
        }

        assert.equal(logic.checks.size, 0);
        assert.deepEqual(accentState(win), { shown: true, field: true, box: true });
    });
});
