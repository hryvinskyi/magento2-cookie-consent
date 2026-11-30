/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */
// @ts-check

/*
 * Tracker patterns: which declared tracker a storage name belongs to. A pattern is matched by splitting it on its
 * wildcard, never by building a regular expression from it. The server applies the same rules.
 */
parts['pattern'] = function () {
    'use strict';

    /** Printable ASCII without `;`, `,` and `=`; the empty string passes */
    const ALPHABET = /^[\x21-\x2B\x2D-\x3A\x3C\x3E-\x7E]*$/;
    const WILDCARD = '*';
    const MAX_LENGTH = 128;
    const MAX_WILDCARDS = 3;

    /**
     * Why a value is not a pattern, or null when it is one
     *
     * Refused, in this order: an empty value, a character outside the alphabet, more than 128 characters, more
     * than three wildcards or two in a row. The alphabet comes before the length, so a value with a character
     * outside it is refused for that character whatever its length.
     *
     * @param {string} value
     * @returns {TrackerPatternRefusal | null}
     */
    function refusal(value) {
        if (value === '') {
            return 'empty';
        }
        if (!ALPHABET.test(value)) {
            return 'character';
        }
        if (value.length > MAX_LENGTH) {
            return 'too_long';
        }
        if (value.split(WILDCARD).length - 1 > MAX_WILDCARDS || value.indexOf(WILDCARD + WILDCARD) !== -1) {
            return 'wildcards';
        }

        return null;
    }

    /**
     * @param {string} value
     * @returns {boolean}
     */
    function isValid(value) {
        return refusal(value) === null;
    }

    /**
     * Whether a name matches the literal pieces between a pattern's wildcards
     *
     * An exact pattern equals the name. Otherwise the name holds only characters of the alphabet, starts with the
     * first piece and ends with the last; each piece in between is found leftmost at least one character after
     * the previous one, and every wildcard covers at least one character.
     *
     * @param {readonly string[]} pieces
     * @param {string} name
     * @returns {boolean}
     */
    function piecesMatch(pieces, name) {
        const head = pieces[0];
        const tail = pieces[pieces.length - 1];
        if (head === undefined || tail === undefined) {
            return false;
        }
        if (pieces.length === 1) {
            return name === head;
        }
        if (!ALPHABET.test(name) || !name.startsWith(head) || !name.endsWith(tail)) {
            return false;
        }

        let position = head.length;
        for (let index = 1; index < pieces.length - 1; index++) {
            const piece = pieces[index];
            if (piece === undefined || position + 1 >= name.length) {
                return false;
            }
            const found = name.indexOf(piece, position + 1);
            if (found === -1) {
                return false;
            }
            position = found + piece.length;
        }

        return name.length - tail.length >= position + 1;
    }

    /**
     * Whether a name matches a pattern; an invalid pattern matches nothing
     *
     * @param {string} pattern
     * @param {string} name
     * @returns {boolean}
     */
    function matches(pattern, name) {
        return isValid(pattern) && piecesMatch(pattern.split(WILDCARD), name);
    }

    /**
     * Negative when the first wildcard entry takes precedence: the longer literal prefix, then the greater
     * literal length, then the pattern that sorts first
     *
     * @param {{pieces: readonly string[], value: string}} first
     * @param {{pieces: readonly string[], value: string}} second
     * @returns {number}
     */
    function precedes(first, second) {
        return (second.pieces[0] || '').length - (first.pieces[0] || '').length
            || literalLength(second) - literalLength(first)
            || (first.value < second.value ? -1 : (first.value > second.value ? 1 : 0));
    }

    /**
     * Characters of a pattern that are not wildcards
     *
     * @param {{pieces: readonly string[], value: string}} entry
     * @returns {number}
     */
    function literalLength(entry) {
        return entry.value.length - (entry.pieces.length - 1);
    }

    /**
     * Resolves a name among declared trackers of its storage kind
     *
     * An exact pattern equal to the name wins, found through a map without a scan; else the matching wildcard
     * pattern of highest precedence. Of two entries with the same pattern and kind the first declared wins. An
     * entry whose pattern is not valid is left out: it could not be declared, so it matches nothing.
     *
     * @param {readonly DeclaredTracker[]} declared
     * @returns {TrackerMatcher}
     */
    function matcher(declared) {
        /** @type {Map<string, Map<string, DeclaredTracker>>} */
        const exact = new Map();

        /** @type {Map<string, {pieces: readonly string[], value: string, entry: DeclaredTracker}[]>} */
        const wildcards = new Map();

        declared.forEach(function (entry) {
            const value = entry[0];
            const kind = entry[1];
            if (!isValid(value)) {
                return;
            }
            const pieces = value.split(WILDCARD);
            if (pieces.length > 1) {
                const list = wildcards.get(kind) || [];
                list.push({ pieces: pieces, value: value, entry: entry });
                wildcards.set(kind, list);
                return;
            }
            const names = exact.get(kind) || new Map();
            if (!names.has(value)) {
                names.set(value, entry);
            }
            exact.set(kind, names);
        });

        wildcards.forEach(function (list) {
            list.sort(precedes);
        });

        return Object.freeze({
            match: function (/** @type {string} */ name, /** @type {StorageKind} */ kind) {
                const names = exact.get(kind);
                const found = names === undefined ? undefined : names.get(name);
                if (found !== undefined) {
                    return found;
                }

                const winner = (wildcards.get(kind) || []).find(function (candidate) {
                    return piecesMatch(candidate.pieces, name);
                });

                return winner === undefined ? null : winner.entry;
            }
        });
    }

    return Object.freeze({
        refusal: refusal,
        isValid: isValid,
        matches: matches,
        matcher: matcher
    });
};
