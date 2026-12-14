/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */
// @ts-check

/*
 * The consent model: how the cookie spells a state, how a decision becomes a state, and what a state allows now
 * under a policy. The server applies the same rules; both run the same test vectors.
 */
parts['consent'] = function () {
    'use strict';

    /** A lower-case letter, then up to 31 lower-case letters, digits or underscores */
    const CODE = /^[a-z][a-z0-9_]{0,31}$/;
    const UUID_V4 = /^[0-9a-f]{8}-[0-9a-f]{4}-4[0-9a-f]{3}-[89ab][0-9a-f]{3}-[0-9a-f]{12}$/;
    const REVISION = /^[1-9][0-9]{0,8}$/;
    const SECONDS = /^[1-9][0-9]{9}$/;
    const VERSION = '1';
    const FIELD_SEPARATOR = '.';
    const CODE_SEPARATOR = '-';
    const FIELD_COUNT = 6;
    const MAX_CODES = 32;

    /** Longer than any value a state can have: 32 codes of 32 characters make 1126 */
    const MAX_LENGTH = 1200;
    const FIRST_SECOND = 1000000000;
    const LAST_SECOND = 9999999999;

    /** How far ahead of the clock a decided time may lie, in seconds */
    const CLOCK_SKEW = 300;

    /** @type {UndecidedState} */
    const UNDECIDED = Object.freeze({ decided: /** @type {const} */ (false) });

    /**
     * What each method grants; only a custom choice reads the chosen codes, every other method ignores them
     *
     * @type {Readonly<Record<DecisionMethod, (policy: Policy, chosen: readonly string[]) =>
     *     Result<'codes', readonly string[], 'invalid_code' | 'unknown_code'>>>}
     */
    const GRANTS = Object.freeze({
        accept_all: grantEvery,
        reject_all: grantEssential,
        custom: grantChosen,
        withdraw: grantEssential,
        gpc: grantEssential
    });

    /** Where a decision can be made */
    const SOURCES = Object.freeze(/** @type {const} */ ([
        'banner', 'preferences', 'declaration', 'embed', 'signal', 'api'
    ]));

    /** Whether an undecided visitor without a privacy signal is granted every category, not only those granted before a decision */
    const GRANTS_BEFORE_DECISION = Object.freeze({ opt_in: false, opt_out: true, notice: true });

    /**
     * @param {string} value
     * @returns {boolean}
     */
    function isCode(value) {
        return CODE.test(value);
    }

    /**
     * @param {string} value
     * @returns {value is DecisionMethod}
     */
    function isMethod(value) {
        return Object.prototype.hasOwnProperty.call(GRANTS, value);
    }

    /**
     * Whether the value names where a decision was made
     *
     * @param {unknown} value
     * @returns {value is ConsentSource}
     */
    function isSource(value) {
        return SOURCES.some(function (source) {
            return source === value;
        });
    }

    /**
     * Codes in the grammar, one to 32 of them, none repeated
     *
     * @param {readonly string[]} codes
     * @returns {boolean}
     */
    function isCodeList(codes) {
        return codes.length >= 1
            && codes.length <= MAX_CODES
            && new Set(codes).size === codes.length
            && codes.every(isCode);
    }

    /**
     * The policy's codes, in its order, that the predicate keeps
     *
     * @param {Policy} policy
     * @param {(category: PolicyCategory) => boolean} keep
     * @returns {readonly string[]}
     */
    function policyCodes(policy, keep) {
        return Object.freeze(policy.categories.filter(keep).map(function (category) {
            return category.code;
        }));
    }

    /**
     * @returns {boolean}
     */
    function everyCategory() {
        return true;
    }

    /**
     * @param {Policy} policy
     * @param {string} code
     * @returns {boolean}
     */
    function holds(policy, code) {
        return policy.categories.some(function (category) {
            return category.code === code;
        });
    }

    /**
     * The essential code and the given ones, in the policy's order
     *
     * @param {Policy} policy
     * @param {readonly string[]} codes
     * @returns {readonly string[]}
     */
    function withEssential(policy, codes) {
        const wanted = new Set(codes);

        return policyCodes(policy, function (category) {
            return category.essential || wanted.has(category.code);
        });
    }

    /**
     * @param {Policy} policy
     * @returns {Result<'codes', readonly string[], 'invalid_code' | 'unknown_code'>}
     */
    function grantEvery(policy) {
        return { ok: true, codes: policyCodes(policy, everyCategory) };
    }

    /**
     * @param {Policy} policy
     * @returns {Result<'codes', readonly string[], 'invalid_code' | 'unknown_code'>}
     */
    function grantEssential(policy) {
        return { ok: true, codes: withEssential(policy, []) };
    }

    /**
     * The chosen codes plus the essential one; the first chosen code outside the grammar or the policy refuses
     * the choice, in the order given, the grammar checked before the membership
     *
     * @param {Policy} policy
     * @param {readonly string[]} chosen
     * @returns {Result<'codes', readonly string[], 'invalid_code' | 'unknown_code'>}
     */
    function grantChosen(policy, chosen) {
        for (let index = 0; index < chosen.length; index++) {
            const code = chosen[index];
            if (code === undefined || !isCode(code)) {
                return { ok: false, reason: 'invalid_code' };
            }
            if (!holds(policy, code)) {
                return { ok: false, reason: 'unknown_code' };
            }
        }

        return { ok: true, codes: withEssential(policy, chosen) };
    }

    /**
     * The state a cookie value spells; anything that is not exactly a version-1 value is undecided
     *
     * @param {string | null | undefined} value
     * @returns {ConsentState}
     */
    function decode(value) {
        if (typeof value !== 'string' || value === '' || value.length > MAX_LENGTH) {
            return UNDECIDED;
        }

        const fields = value.split(FIELD_SEPARATOR);
        if (fields.length !== FIELD_COUNT || fields[0] !== VERSION) {
            return UNDECIDED;
        }

        const id = fields[1] || '';
        const revision = fields[2] || '';
        const decidedAt = fields[3] || '';
        const method = fields[4] || '';
        const codes = (fields[5] || '').split(CODE_SEPARATOR);
        if (!UUID_V4.test(id)
            || !REVISION.test(revision)
            || !SECONDS.test(decidedAt)
            || !isMethod(method)
            || !isCodeList(codes)
        ) {
            return UNDECIDED;
        }

        return Object.freeze({
            decided: /** @type {const} */ (true),
            id: id,
            revision: Number(revision),
            decidedAt: Number(decidedAt),
            method: method,
            codes: Object.freeze(codes)
        });
    }

    /**
     * The cookie value of a state; an undecided state has none
     *
     * @param {ConsentState} state
     * @returns {string}
     */
    function encode(state) {
        if (!state.decided) {
            return '';
        }

        return [
            VERSION,
            state.id,
            String(state.revision),
            String(state.decidedAt),
            state.method,
            state.codes.join(CODE_SEPARATOR)
        ].join(FIELD_SEPARATOR);
    }

    /**
     * Turns a visitor's act into a state under the policy's revision
     *
     * Checked in this order, the first failure being the reason: the method, the id, the time, then each chosen
     * code of a custom choice. The granted codes are in the policy's order; the method is kept as given.
     *
     * @param {Policy} policy
     * @param {string} method
     * @param {readonly string[]} chosen
     * @param {string} id
     * @param {number} decidedAt
     * @returns {DecisionResult}
     */
    function decide(policy, method, chosen, id, decidedAt) {
        if (!isMethod(method)) {
            return Object.freeze({ ok: /** @type {const} */ (false), reason: /** @type {const} */ ('invalid_method') });
        }
        if (!UUID_V4.test(id)) {
            return Object.freeze({ ok: /** @type {const} */ (false), reason: /** @type {const} */ ('invalid_id') });
        }
        if (!Number.isInteger(decidedAt) || decidedAt < FIRST_SECOND || decidedAt > LAST_SECOND) {
            return Object.freeze({ ok: /** @type {const} */ (false), reason: /** @type {const} */ ('invalid_time') });
        }

        const granted = GRANTS[method](policy, chosen);
        if (!granted.ok) {
            return Object.freeze({ ok: granted.ok, reason: granted.reason });
        }

        return Object.freeze({
            ok: granted.ok,
            state: Object.freeze({
                decided: /** @type {const} */ (true),
                id: id,
                revision: policy.revision,
                decidedAt: decidedAt,
                method: method,
                codes: granted.codes
            })
        });
    }

    /**
     * What an undecided visitor is allowed: the essential code only under a privacy signal; every code under a
     * model that grants before a decision; under opt-in, the essential code and the categories granted before a
     * decision
     *
     * @param {Policy} policy
     * @param {boolean} privacySignal
     * @returns {readonly string[]}
     */
    function beforeDecision(policy, privacySignal) {
        if (privacySignal) {
            return withEssential(policy, []);
        }

        return GRANTS_BEFORE_DECISION[policy.model]
            ? policyCodes(policy, everyCategory)
            : withEssential(policy, policy.grantedBeforeDecision);
    }

    /**
     * Whether the policy accepts the state now: decided under its revision, not too far ahead of the clock and
     * younger than its lifetime
     *
     * @param {Policy} policy
     * @param {ConsentState} state
     * @param {number} now unix seconds
     * @returns {boolean}
     */
    function validates(policy, state, now) {
        return state.decided
            && state.revision === policy.revision
            && state.decidedAt <= now + CLOCK_SKEW
            && now - state.decidedAt < policy.lifetime;
    }

    /**
     * The state as it applies now: a state the policy accepts allows its granted codes the policy still holds
     * and the essential one; otherwise the visitor is undecided, allowed what the policy allows before a decision,
     * with no id, method or time whatever the cookie said
     *
     * @param {Policy} policy
     * @param {ConsentState} state
     * @param {number} now unix seconds
     * @param {boolean} privacySignal
     * @returns {Judgement}
     */
    function judge(policy, state, now, privacySignal) {
        if (!state.decided || !validates(policy, state, now)) {
            return Object.freeze({
                decided: /** @type {const} */ (false),
                allowed: beforeDecision(policy, privacySignal),
                id: null,
                method: null,
                decidedAt: null
            });
        }

        return Object.freeze({
            decided: /** @type {const} */ (true),
            allowed: withEssential(policy, state.codes),
            id: state.id,
            method: state.method,
            decidedAt: state.decidedAt
        });
    }

    /**
     * Whether the judgement allows a code; a code the policy does not hold is never allowed
     *
     * @param {Judgement} judgement
     * @param {Policy} policy
     * @param {string} code
     * @returns {boolean}
     */
    function allows(judgement, policy, code) {
        return holds(policy, code) && judgement.allowed.indexOf(code) !== -1;
    }

    return Object.freeze({
        isCode: isCode,
        decode: decode,
        encode: encode,
        decide: decide,
        validates: validates,
        judge: judge,
        allows: allows,
        isSource: isSource
    });
};
