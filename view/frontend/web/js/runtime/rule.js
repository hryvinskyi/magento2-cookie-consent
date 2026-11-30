/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */
// @ts-check

/*
 * Blocking rules: which category gates a script address, an inline script's text or an embed's address. The
 * server reads a subject with the same steps and ranks rules the same way, so what one holds back the other does.
 */
parts['rule'] = function () {
    'use strict';

    const WILDCARD_LEAD = '*.';
    const MAX_HOST = 253;
    const MAX_PATH = 200;

    /** An address subject is read only up to this many bytes of UTF-8 */
    const MAX_SUBJECT_BYTES = 2048;

    /** An inline text is searched only in its first this many bytes of UTF-8 */
    const SEARCHED_BYTES = 200000;
    const MIN_FRAGMENT = 4;
    const MAX_FRAGMENT = 256;

    /** Labels of lower-case letters, digits and hyphens joined by dots, optionally led by `*.` */
    const HOST_PATTERN = /^(?:\*\.)?[a-z0-9-]+(?:\.[a-z0-9-]+)*$/;

    /** A slash, then printable ASCII without `#`, `*` and `?` */
    const PATH_PATTERN = /^\/[\x21\x22\x24-\x29\x2B-\x3E\x40-\x7E]*$/;

    /** What a subject's host may hold once lower-cased */
    const HOST_CHARACTERS = /^[a-z0-9.-]+$/;

    /** Printable ASCII, space included */
    const FRAGMENT_ALPHABET = /^[\x20-\x7E]*$/;
    const UPPER_CASE = /[A-Z]/g;
    const DIGITS = /^[0-9]*$/;
    const REMOVED_ANYWHERE = /[\t\n\r]/g;

    /** The address prefixes a subject may start with, compared without regard to letter case */
    const SCHEMES = Object.freeze(['https://', 'http://', '//']);

    /**
     * @typedef {object} RuleSyntax
     * @property {(value: string) => Result<'value', string, RulePatternRefusal>} normalize the pattern as kept
     * @property {(pattern: string, subject: string) => boolean} matches for a pattern this syntax normalized
     * @property {(first: string, second: string) => number} compare negative when the first takes precedence
     */

    /** @type {RuleSyntax} */
    const ADDRESS = Object.freeze({
        normalize: normalizeAddress,
        matches: addressMatches,
        compare: compareAddresses
    });

    /** @type {RuleSyntax} */
    const INLINE = Object.freeze({
        normalize: normalizeFragment,
        matches: fragmentMatches,
        compare: compareFragments
    });

    /** @type {Readonly<Record<RuleTarget, RuleSyntax>>} */
    const SYNTAXES = Object.freeze({
        script_src: ADDRESS,
        script_inline: INLINE,
        embed_src: ADDRESS
    });

    /**
     * ASCII letters lower-cased, every other character kept
     *
     * @param {string} value
     * @returns {string}
     */
    function lowerAscii(value) {
        return value.replace(UPPER_CASE, function (letter) {
            return String.fromCharCode(letter.charCodeAt(0) + 32);
        });
    }

    /**
     * How many code units of the text fit in a number of bytes of UTF-8, a character never split
     *
     * A code point below U+0080 takes one byte, below U+0800 two, a surrogate pair four and any other code unit
     * three, a lone surrogate included.
     *
     * @param {string} text
     * @param {number} bytes
     * @returns {number}
     */
    function unitsWithin(text, bytes) {
        if (text.length * 3 <= bytes) {
            return text.length;
        }

        let used = 0;
        let index = 0;
        while (index < text.length) {
            const unit = text.charCodeAt(index);
            const next = text.charCodeAt(index + 1);
            const pair = unit >= 0xD800 && unit <= 0xDBFF && next >= 0xDC00 && next <= 0xDFFF;
            const size = unit < 0x80 ? 1 : (unit < 0x800 ? 2 : (pair ? 4 : 3));
            if (used + size > bytes) {
                return index;
            }
            used += size;
            index += pair ? 2 : 1;
        }

        return index;
    }

    /**
     * @param {string} text
     * @param {number} bytes
     * @returns {boolean}
     */
    function longerThan(text, bytes) {
        return unitsWithin(text, bytes) < text.length;
    }

    /**
     * The text without every leading and trailing character from U+0000 to U+0020
     *
     * @param {string} text
     * @returns {string}
     */
    function trimControls(text) {
        let start = 0;
        let end = text.length;
        while (start < end && text.charCodeAt(start) <= 0x20) {
            start++;
        }
        while (end > start && text.charCodeAt(end - 1) <= 0x20) {
            end--;
        }

        return text.slice(start, end);
    }

    /**
     * The position of the first of the characters in the text, or its length when it holds none
     *
     * @param {string} text
     * @param {string} characters
     * @returns {number}
     */
    function firstOf(text, characters) {
        for (let index = 0; index < text.length; index++) {
            if (characters.indexOf(text.charAt(index)) !== -1) {
                return index;
            }
        }

        return text.length;
    }

    /**
     * The host and the path of a pattern: what precedes its first `/`, and the rest
     *
     * @param {string} value
     * @returns {{host: string, path: string}}
     */
    function split(value) {
        const slash = value.indexOf('/');

        return slash === -1
            ? { host: value, path: '' }
            : { host: value.slice(0, slash), path: value.slice(slash) };
    }

    /**
     * An address pattern as kept, `host` or `host/path-prefix`, the host lower-cased and the path as written
     *
     * Refused, in this order: an empty value, the host, the path.
     *
     * @param {string} value
     * @returns {Result<'value', string, RulePatternRefusal>}
     */
    function normalizeAddress(value) {
        if (value === '') {
            return { ok: false, reason: 'empty' };
        }

        const pieces = split(value);
        const host = lowerAscii(pieces.host);
        if (host.length > MAX_HOST || !HOST_PATTERN.test(host)) {
            return { ok: false, reason: 'host' };
        }
        if (pieces.path !== '' && (pieces.path.length > MAX_PATH || !PATH_PATTERN.test(pieces.path))) {
            return { ok: false, reason: 'path' };
        }

        return { ok: true, value: host + pieces.path };
    }

    /**
     * What follows an accepted scheme prefix, or null when the address starts with none
     *
     * @param {string} address
     * @returns {string | null}
     */
    function afterScheme(address) {
        const start = lowerAscii(address.slice(0, 8));
        const scheme = SCHEMES.find(function (prefix) {
            return start.startsWith(prefix);
        });

        return scheme === undefined ? null : address.slice(scheme.length);
    }

    /**
     * The authority without a trailing `:` that only digits follow
     *
     * @param {string} authority
     * @returns {string}
     */
    function withoutPort(authority) {
        const colon = authority.lastIndexOf(':');

        return colon !== -1 && DIGITS.test(authority.slice(colon + 1)) ? authority.slice(0, colon) : authority;
    }

    /**
     * The host and the path of an address subject, or null when no rule can recognise it
     *
     * The steps a browser takes, in order: every tab, line feed and carriage return is removed, then every
     * leading and trailing character up to U+0020; more than 2048 bytes is no address; a backslash is a slash;
     * only `http://`, `https://` and `//` lead to a host; the authority ends at the first `/`, `?` or `#` and
     * loses everything up to its last `@`, a trailing `:` with only digits after it and one trailing dot; the
     * lower-cased host must be letters, digits, dots and hyphens; the path ends at the first `?` or `#` and is
     * `/` when empty.
     *
     * @param {string} subject
     * @returns {{host: string, path: string} | null}
     */
    function readAddress(subject) {
        const address = trimControls(subject.replace(REMOVED_ANYWHERE, ''));
        if (longerThan(address, MAX_SUBJECT_BYTES)) {
            return null;
        }

        const rest = afterScheme(address.split('\\').join('/'));
        if (rest === null) {
            return null;
        }

        const end = firstOf(rest, '/?#');
        const after = rest.slice(end);
        let authority = rest.slice(0, end);
        authority = authority.slice(authority.lastIndexOf('@') + 1);
        authority = withoutPort(authority);
        if (authority.endsWith('.')) {
            authority = authority.slice(0, -1);
        }

        const host = lowerAscii(authority);
        if (!HOST_CHARACTERS.test(host)) {
            return null;
        }

        const path = after.slice(0, firstOf(after, '?#'));

        return { host: host, path: path === '' ? '/' : path };
    }

    /**
     * Whether a subject's host is the pattern's host, or for a `*.` host one or more labels in front of its rest
     *
     * @param {string} patternHost
     * @param {string} host
     * @returns {boolean}
     */
    function hostMatches(patternHost, host) {
        if (!patternHost.startsWith(WILDCARD_LEAD)) {
            return host === patternHost;
        }

        const suffix = patternHost.slice(WILDCARD_LEAD.length - 1);

        return host.length > suffix.length && host.endsWith(suffix);
    }

    /**
     * @param {string} pattern
     * @param {string} subject
     * @returns {boolean}
     */
    function addressMatches(pattern, subject) {
        const address = readAddress(subject);
        if (address === null) {
            return false;
        }

        const pieces = split(pattern);

        return hostMatches(pieces.host, address.host) && address.path.startsWith(pieces.path);
    }

    /**
     * An exact host before a `*.` host, of two hosts the longer, then the longer path prefix
     *
     * @param {string} first
     * @param {string} second
     * @returns {number}
     */
    function compareAddresses(first, second) {
        const a = split(first);
        const b = split(second);

        return Number(a.host.startsWith(WILDCARD_LEAD)) - Number(b.host.startsWith(WILDCARD_LEAD))
            || b.host.length - a.host.length
            || b.path.length - a.path.length;
    }

    /**
     * An inline fragment as kept: four to 256 printable ASCII characters, space included
     *
     * Refused, in this order: an empty value, a character outside that alphabet, too short, too long.
     *
     * @param {string} value
     * @returns {Result<'value', string, RulePatternRefusal>}
     */
    function normalizeFragment(value) {
        if (value === '') {
            return { ok: false, reason: 'empty' };
        }
        if (!FRAGMENT_ALPHABET.test(value)) {
            return { ok: false, reason: 'character' };
        }
        if (value.length < MIN_FRAGMENT) {
            return { ok: false, reason: 'too_short' };
        }
        if (value.length > MAX_FRAGMENT) {
            return { ok: false, reason: 'too_long' };
        }

        return { ok: true, value: value };
    }

    /**
     * Whether the text holds the fragment wholly within its first 200 000 bytes, case-sensitively
     *
     * @param {string} fragment
     * @param {string} text
     * @returns {boolean}
     */
    function fragmentMatches(fragment, text) {
        return fragment !== '' && text.slice(0, unitsWithin(text, SEARCHED_BYTES)).indexOf(fragment) !== -1;
    }

    /**
     * The longer fragment first
     *
     * @param {string} first
     * @param {string} second
     * @returns {number}
     */
    function compareFragments(first, second) {
        return second.length - first.length;
    }

    /**
     * @param {string} target
     * @returns {target is RuleTarget}
     */
    function isTarget(target) {
        return Object.prototype.hasOwnProperty.call(SYNTAXES, target);
    }

    /**
     * Why a value is not a pattern of the target, or null when it is one
     *
     * @param {RuleTarget} target
     * @param {string} value
     * @returns {RulePatternRefusal | null}
     */
    function refusal(target, value) {
        const normalized = SYNTAXES[target].normalize(value);

        return normalized.ok ? null : normalized.reason;
    }

    /**
     * The rules grouped by target, each group in precedence order, answering with the first rule that matches
     *
     * The sort is stable, so rules that precedence does not tell apart keep the order they were given in. A rule
     * whose pattern its target refuses, or whose target is unknown, is left out: it could not be declared. A match
     * carries the id of the merchant's stored rule that won; a contributed rule's match has none.
     *
     * @param {readonly BlockingRule[]} rules
     * @returns {RuleSet}
     */
    function ruleSet(rules) {
        /** @type {Record<RuleTarget, {pattern: string, match: RuleMatch}[]>} */
        const grouped = { script_src: [], script_inline: [], embed_src: [] };

        rules.forEach(function (rule) {
            if (!isTarget(rule.target)) {
                return;
            }
            const normalized = SYNTAXES[rule.target].normalize(rule.pattern);
            const match = { category: rule.category, label: rule.label };
            if (normalized.ok) {
                grouped[rule.target].push({
                    pattern: normalized.value,
                    match: Object.freeze(rule.id === undefined ? match : { ...match, id: rule.id })
                });
            }
        });

        Object.keys(SYNTAXES).forEach(function (target) {
            if (isTarget(target)) {
                const syntax = SYNTAXES[target];
                grouped[target].sort(function (first, second) {
                    return syntax.compare(first.pattern, second.pattern);
                });
            }
        });

        /**
         * @param {RuleTarget} target
         * @param {string} subject
         * @returns {RuleMatch | null}
         */
        function first(target, subject) {
            const syntax = SYNTAXES[target];
            const winner = grouped[target].find(function (rule) {
                return syntax.matches(rule.pattern, subject);
            });

            return winner === undefined ? null : winner.match;
        }

        return Object.freeze({
            script: function (/** @type {string} */ src) {
                return first('script_src', src);
            },
            inline: function (/** @type {string} */ text) {
                return first('script_inline', text);
            },
            embed: function (/** @type {string} */ src) {
                return first('embed_src', src);
            }
        });
    }

    return Object.freeze({
        refusal: refusal,
        ruleSet: ruleSet
    });
};
