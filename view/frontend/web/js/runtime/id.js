/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */
// @ts-check

/*
 * Consent ids: lower-case UUIDs version 4 from the platform's cryptographic randomness, never from a
 * pseudo-random generator, which would make one visitor's id guessable from another's.
 */
parts['id'] = function (deps) {
    'use strict';

    const crypto = deps.crypto;

    /**
     * Sixteen random bytes with the version and variant bits of a version 4 UUID, spelled in hex groups
     *
     * @returns {string}
     */
    function fromBytes() {
        const hex = Array.from(crypto.getRandomValues(new Uint8Array(16)), function (byte, index) {
            const value = index === 6 ? (byte & 0x0f) | 0x40 : (index === 8 ? (byte & 0x3f) | 0x80 : byte);

            return (value + 0x100).toString(16).slice(1);
        }).join('');

        return [hex.slice(0, 8), hex.slice(8, 12), hex.slice(12, 16), hex.slice(16, 20), hex.slice(20)].join('-');
    }

    return Object.freeze({
        uuid: function () {
            return typeof crypto.randomUUID === 'function' ? crypto.randomUUID().toLowerCase() : fromBytes();
        }
    });
};
