/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */
// @ts-check

import assert from 'node:assert/strict';
import { describe, it } from 'node:test';
import { loadPart } from './load-part.mjs';
import { load, map, plain, strings } from './vectors.mjs';

/**
 * The banner's options a store prints, from the shared config vector, read back through the runtime's config
 * parser: every key of the published `BannerOptions` type is there, nothing else is, each value has the type's
 * shape, and the record reaches a UI module as the flat options it is given.
 */

/** @satisfies {Record<BannerOptions['look'], true>} */
const LOOKS = { ink: true, contrast: true, paper: true };
/** @satisfies {Record<BannerOptions['layout'], true>} */
const LAYOUTS = { bar: true, box: true, dialog: true };
/** @satisfies {Record<BannerOptions['barPosition'], true>} */
const BAR_POSITIONS = { bottom: true, top: true };
/** @satisfies {Record<BannerOptions['corner'], true>} */
const CORNERS = { end: true, start: true };
/** @satisfies {Record<BannerOptions['scheme'], true>} */
const SCHEMES = { light: true, dark: true, auto: true };
/** @satisfies {Record<BannerOptions['corners'], true>} */
const CORNER_SHAPES = { square: true, soft: true, round: true };
/** @satisfies {Record<BannerOptions['buttons'], true>} */
const BUTTON_STYLES = { ink: true, own: true };
/** @satisfies {Record<BannerOptions['trigger'], true>} */
const TRIGGERS = { float: true, footer: true };

/**
 * A check that the value is one of the choices
 *
 * @param {Readonly<Record<string, true>>} choices
 * @returns {(value: unknown) => boolean}
 */
function oneOf(choices) {
    return function (value) {
        return typeof value === 'string' && Object.hasOwn(choices, value);
    };
}

/**
 * @param {unknown} value
 * @returns {boolean}
 */
function text(value) {
    return typeof value === 'string' && value.trim() !== '';
}

/**
 * An own colour: none, or `#` and six lower-case hexadecimal digits
 *
 * @param {unknown} value
 * @returns {boolean}
 */
function ownColour(value) {
    return value === '' || (typeof value === 'string' && /^#[0-9a-f]{6}$/.test(value));
}

/**
 * One check per key of the published type: a key missing here, or one the type does not have, fails the type check
 *
 * @satisfies {Record<keyof BannerOptions, (value: unknown) => boolean>}
 */
const CHECKS = {
    look: oneOf(LOOKS),
    layout: oneOf(LAYOUTS),
    barPosition: oneOf(BAR_POSITIONS),
    corner: oneOf(CORNERS),
    scheme: oneOf(SCHEMES),
    corners: oneOf(CORNER_SHAPES),
    buttons: oneOf(BUTTON_STYLES),
    accent: (value) => typeof value === 'string' && /^#[0-9a-f]{6}$/.test(value),
    backgroundColour: ownColour,
    textColour: ownColour,
    buttonTextColour: ownColour,
    trigger: oneOf(TRIGGERS),
    zIndex: (value) => Number.isInteger(value) && Number(value) >= 0 && Number(value) <= 2147483647,
    privacyUrl: (value) => typeof value === 'string',
    textTitle: text,
    textMessage: text,
    textAccept: text,
    textReject: text,
    textChoose: text,
    textLink: text,
    textRenewalTitle: text,
    textRenewalMessage: text,
    textSignalNotice: text,
    textSaved: text
};

/**
 * The banner's options are flat options: this compiles only while every value fits the flat record
 *
 * @param {BannerOptions} banner
 * @returns {UiOptions}
 */
function asUiOptions(banner) {
    return banner;
}

describe('the banner options of the config vector', function () {
    const config = loadPart('config')({ consent: loadPart('consent')() });
    const vectors = load('config');
    const canonical = map(vectors['document'], 'document');
    const printed = map(map(canonical['ui'], 'document.ui')['options'], 'document.ui.options');

    /**
     * The options as the parser hands them on
     *
     * @returns {UiOptions}
     */
    function parsedOptions() {
        const result = config.parse(canonical, { origins: strings(vectors, 'origins') });
        if (!result.ok) {
            throw new Error('The canonical document is refused at ' + result.reason);
        }

        return result.config.ui.options;
    }

    it('are parsed as the flat record they are printed as', function () {
        assert.deepEqual(plain(parsedOptions()), printed);
    });

    it('hold exactly the keys of the published type', function () {
        assert.deepEqual(Object.keys(parsedOptions()).sort(), Object.keys(CHECKS).sort());
    });

    Object.entries(CHECKS).forEach(function ([key, check]) {
        it('hold ' + key + ' in the shape the published type gives it', function () {
            assert.equal(check(parsedOptions()[key]), true, key + ' is ' + JSON.stringify(printed[key]));
        });
    });

    it('pass through as the options a UI module is given', function () {
        /** @type {BannerOptions} */
        const sample = {
            look: 'paper',
            layout: 'bar',
            barPosition: 'top',
            corner: 'start',
            scheme: 'dark',
            corners: 'round',
            buttons: 'own',
            accent: '#123abc',
            backgroundColour: '#231a2c',
            textColour: '',
            buttonTextColour: '#ffffff',
            trigger: 'footer',
            zIndex: 0,
            privacyUrl: 'https://shop.example/privacy-policy',
            textTitle: 'T',
            textMessage: 'M',
            textAccept: 'A',
            textReject: 'R',
            textChoose: 'C',
            textLink: 'L',
            textRenewalTitle: 'RT',
            textRenewalMessage: 'RM',
            textSignalNotice: 'S',
            textSaved: 'D'
        };
        const flat = asUiOptions(sample);

        Object.entries(CHECKS).forEach(function ([key, check]) {
            assert.equal(check(flat[key]), true, key);
        });
    });
});
