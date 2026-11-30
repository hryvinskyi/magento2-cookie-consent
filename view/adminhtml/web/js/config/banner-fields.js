/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */
// @ts-check

/*
 * The configuration page's field logic for the consent banner, which the stock form's dependencies cannot express:
 *
 * - the accent colour's row shows for the Paper look, or for Ink with "Your colour", and hides otherwise; while
 *   hidden, its field is disabled, so the form neither checks nor sends it and the stored colour stays;
 * - choosing a look sets Corners to the look's own shape and unticks Corners' "Use …" box, so the shape is saved
 *   at this scope;
 * - three checks join the form's own validator, so a failing one stops Save Config as a required field does, the
 *   field marked and the message under it: the revision is a whole number not below the current one, the accent a
 *   six-digit hex colour, the stacking level a whole number. The settings' own checks on save stay the authority.
 *
 * Started the platform's way, on the preview's element, with
 * `{revision, fields: {revision, look, buttons, corners, accent, zIndex: form element id}, lookCorners: {look: shape}}`.
 * The checks are added by name (`hryvinskyi-cc-revision`, `hryvinskyi-cc-colour`, `hryvinskyi-cc-level`); a field
 * takes one by carrying that class. A field the page does not draw at its scope is left alone.
 */
define(['jquery', 'mage/translate', 'mage/validation'], function (
    /** @type {AdminJQuery} */ $,
    /** @type {(text: string) => string} */ $t
) {
    'use strict';

    const MAX_LEVEL = 2147483647;

    /**
     * Whether the accent colour is in use, by look: Paper always, Ink with its buttons in the shop's own colour
     *
     * @type {Readonly<Record<string, (buttons: string) => boolean>>}
     */
    const ACCENT_IN_USE = Object.freeze({
        ink: function (buttons) {
            return buttons === 'own';
        },
        contrast: function () {
            return false;
        },
        paper: function () {
            return true;
        }
    });

    /**
     * @typedef {object} FieldIds
     * @property {string} revision
     * @property {string} look
     * @property {string} buttons
     * @property {string} corners
     * @property {string} accent
     * @property {string} zIndex
     */

    /**
     * @typedef {object} FieldsConfig
     * @property {number} revision
     * @property {FieldIds} fields
     * @property {Readonly<Record<string, string>>} lookCorners
     */

    /**
     * @param {string} look
     * @param {string} buttons
     * @returns {boolean}
     */
    function accentInUse(look, buttons) {
        const rule = ACCENT_IN_USE[look];

        return rule !== undefined && rule(buttons);
    }

    /**
     * @param {string} value
     * @param {number} current
     * @returns {boolean}
     */
    function isRevision(value, current) {
        const typed = value.trim();

        return /^\d+$/.test(typed) && Number(typed) >= current;
    }

    /**
     * @param {string} value
     * @returns {boolean}
     */
    function isColour(value) {
        return /^#[0-9a-f]{6}$/i.test(value.trim());
    }

    /**
     * @param {string} value
     * @returns {boolean}
     */
    function isLevel(value) {
        const typed = value.trim();

        return /^\d{1,10}$/.test(typed) && Number(typed) <= MAX_LEVEL;
    }

    /**
     * @param {unknown} value
     * @returns {value is Readonly<Record<string, unknown>>}
     */
    function isRecord(value) {
        return typeof value === 'object' && value !== null && !Array.isArray(value);
    }

    /**
     * The field logic's config, or null when it is not one
     *
     * @param {unknown} raw
     * @returns {FieldsConfig | null}
     */
    function parseConfig(raw) {
        if (!isRecord(raw) || !isRecord(raw['fields']) || !isRecord(raw['lookCorners'])) {
            return null;
        }
        const fields = raw['fields'];
        const corners = raw['lookCorners'];
        const id = function (/** @type {string} */ role) {
            const value = fields[role];

            return typeof value === 'string' ? value : '';
        };
        /** @type {Record<string, string>} */
        const lookCorners = {};
        Object.keys(corners).forEach(function (look) {
            const shape = corners[look];
            if (typeof shape === 'string') {
                lookCorners[look] = shape;
            }
        });
        const revision = raw['revision'];

        return Object.freeze({
            revision: typeof revision === 'number' && Number.isInteger(revision) ? revision : 0,
            fields: Object.freeze({
                revision: id('revision'),
                look: id('look'),
                buttons: id('buttons'),
                corners: id('corners'),
                accent: id('accent'),
                zIndex: id('zIndex')
            }),
            lookCorners: Object.freeze(lookCorners)
        });
    }

    /**
     * A form control of the page by its id, or null
     *
     * @param {Document} doc
     * @param {string} id
     * @returns {HTMLInputElement | HTMLSelectElement | HTMLTextAreaElement | null}
     */
    function control(doc, id) {
        const win = doc.defaultView;
        const element = id === '' ? null : doc.getElementById(id);
        if (win === null || element === null) {
            return null;
        }

        return element instanceof win.HTMLInputElement || element instanceof win.HTMLSelectElement
            || element instanceof win.HTMLTextAreaElement ? element : null;
    }

    /**
     * The "Use …" box of a field, or null at the default scope
     *
     * @param {Document} doc
     * @param {string} id
     * @returns {HTMLInputElement | null}
     */
    function inheritBox(doc, id) {
        const win = doc.defaultView;
        const box = doc.getElementById(id + '_inherit');

        return win !== null && box instanceof win.HTMLInputElement && box.type === 'checkbox' ? box : null;
    }

    /**
     * Shows or hides the accent colour's row as the look and the buttons say
     *
     * @param {Document} doc
     * @param {FieldIds} ids
     * @returns {void}
     */
    function placeAccent(doc, ids) {
        const accent = control(doc, ids.accent);
        const look = control(doc, ids.look);
        if (accent === null || look === null) {
            return;
        }
        const buttons = control(doc, ids.buttons);
        const shown = accentInUse(look.value, buttons === null ? '' : buttons.value);
        const row = doc.getElementById('row_' + ids.accent);
        const inherit = inheritBox(doc, ids.accent);
        if (row !== null) {
            row.style.setProperty('display', shown ? '' : 'none');
        }
        accent.disabled = !shown || (inherit !== null && inherit.checked);
        accent.classList.toggle('ignore-validate', !shown);
        if (inherit !== null) {
            inherit.disabled = !shown;
        }
    }

    /**
     * Sets Corners to the chosen look's own shape, at this scope
     *
     * @param {Document} doc
     * @param {FieldsConfig} config
     * @returns {void}
     */
    function resetCorners(doc, config) {
        const look = control(doc, config.fields.look);
        const corners = control(doc, config.fields.corners);
        const win = doc.defaultView;
        const shape = look === null ? undefined : config.lookCorners[look.value];
        if (corners === null || win === null || shape === undefined) {
            return;
        }
        const inherit = inheritBox(doc, config.fields.corners);
        if (inherit !== null && inherit.checked) {
            inherit.click();
            inherit.checked = false;
        }
        corners.disabled = false;
        corners.value = shape;
        corners.dispatchEvent(new win.Event('change', { bubbles: true }));
    }

    /**
     * Adds a check to the form's validator; a field takes it by carrying its name as a class, as the settings'
     * declarations give the revision, the accent colour and the stacking level
     *
     * @param {string} name
     * @param {(value: string) => boolean} check
     * @param {string} message
     * @returns {void}
     */
    function addCheck(name, check, message) {
        $.validator.addMethod(name, function (value) {
            return check(typeof value === 'string' ? value : '');
        }, message);
    }

    /**
     * Starts the field logic on the page
     *
     * @param {FieldsConfig} config
     * @param {Document} doc
     * @returns {void}
     */
    function start(config, doc) {
        const ids = config.fields;
        const watched = [ids.look, ids.buttons, ids.accent + '_inherit'];
        doc.addEventListener('change', function (event) {
            const target = event.target;
            const win = doc.defaultView;
            const id = win !== null && target instanceof win.Element ? target.id : '';
            if (id === ids.look) {
                resetCorners(doc, config);
            }
            if (watched.includes(id)) {
                placeAccent(doc, ids);
            }
        });
        placeAccent(doc, ids);

        addCheck('hryvinskyi-cc-revision', function (value) {
            return isRevision(value, config.revision);
        }, $t('The revision can only go up. It is %1 now.').replace('%1', String(config.revision)));
        addCheck('hryvinskyi-cc-colour', isColour,
            $t('Use a six-digit colour such as #8c4a2b.'));
        addCheck('hryvinskyi-cc-level', isLevel, $t('Enter a whole number.'));
    }

    /**
     * What the platform's loader calls, with the printed config and the element it was started on
     *
     * @param {unknown} raw the config the page printed
     * @param {HTMLElement} element the preview's element
     * @returns {void}
     */
    function init(raw, element) {
        const config = parseConfig(raw);
        if (config === null) {
            console.error('The banner field logic\'s config is not one it reads.');

            return;
        }
        start(config, element.ownerDocument);
    }

    return Object.freeze(Object.assign(init, {
        accentInUse: accentInUse,
        isRevision: isRevision,
        isColour: isColour,
        isLevel: isLevel,
        parseConfig: parseConfig,
        start: start
    }));
});
