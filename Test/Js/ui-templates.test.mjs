/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */
// @ts-check

/*
 * The templates the UI module tests draw from hold what the shared template vector says the server's templates hold,
 * which the server's template test checks on the real render: so the module tests draw from the markup the store
 * prints.
 */
import assert from 'node:assert/strict';
import { after, describe, it } from 'node:test';
import { page } from './fakes/ui-page.mjs';
import { list, load, records, string, strings } from './vectors.mjs';

const vector = load('ui-templates');
const win = page();

after(async function () {
    await win.happyDOM.close();
});

describe('the templates the UI module tests draw from', function () {
    for (const template of records(vector, 'templates')) {
        const id = string(template, 'id');

        for (const layer of records(template, 'layers')) {
            const name = string(layer, 'layer');

            it('hold the ' + name + ' layer of ' + id + ' as the contract says', function () {
                const element = win.document.getElementById(id);
                if (!(element instanceof win.HTMLTemplateElement)) {
                    throw new Error('The page has no template ' + id);
                }
                const root = Array.from(element.content.children).find(function (child) {
                    return child.getAttribute('data-cc-layer') === name;
                });
                if (root === undefined) {
                    throw new Error('The template has no ' + name + ' layer at its top');
                }

                assert.equal(root.classList.contains('hryvinskyi-cc'), true);
                assert.equal(root.getAttribute('role') ?? '', string(layer, 'role'));
                assert.equal(root.getAttribute('data-consent-source') ?? '', string(layer, 'source'));
                const slots = Array.from(root.querySelectorAll('[data-consent-text]'));
                assert.deepEqual(slots.map(function (slot) {
                    return slot.getAttribute('data-consent-text');
                }), strings(layer, 'slots'));
                slots.forEach(function (slot) {
                    assert.equal(slot.textContent, '', 'A slot is empty.');
                });
                assert.deepEqual(Array.from(root.querySelectorAll('[data-consent-action]')).map(function (hook) {
                    return hook.getAttribute('data-consent-action');
                }), strings(layer, 'actions'));
                list(layer['hooks'], 'hooks').forEach(function (hook) {
                    assert.equal(root.querySelectorAll('[' + String(hook) + ']').length, 1, String(hook));
                });
                assert.equal(root.querySelectorAll('[style], script').length, 0);
            });
        }
    }
});
