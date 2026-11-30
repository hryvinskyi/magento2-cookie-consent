<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Admin\Rules;

use Hryvinskyi\AdminSetupWizard\Api\Exception\InvalidWizardRequestException;
use Hryvinskyi\CookieConsent\Api\Data\RuleOrigin;

/**
 * Reads what the Blocking rules page's write endpoints are sent, from the JSON body
 *
 * - save: `{"id": the rule's id, absent for a new rule, "kind": "script"|"embed"|"inline", "name": text, "patterns":
 *   [text], "category": a category code, "placeholder": bool, "title": text, "origin": "hand"|"observed"}`; a rule
 *   that is added is never an inline script, and its origin is `hand` unless the page says it was opened from a host
 *   the storefront reported (`observed`); the stored origin of an existing rule never changes;
 * - toggle: `{"id", "on": bool}`;
 * - category: `{"id", "category": a category code}`;
 * - delete: `{"id"}`.
 *
 * A body of the wrong shape is refused as `body`, a kind the page does not add as `kind`, an origin the page does not
 * send as `origin`; the endpoint answers each with status 400. What the rules of a rule refuse (an address outside the
 * grammar, one taken by another rule, an unknown category) is not decided here: it is part of the write's answer.
 *
 * @phpstan-type Submission array{id: int|null, kind: RuleKind, label: string, patterns: list<string>,
 *     category: string, placeholder: bool, title: string, origin: RuleOrigin}
 */
class RulesRequest
{
    public const ID = 'id';
    public const KIND = 'kind';
    public const NAME = 'name';
    public const PATTERNS = 'patterns';
    public const CATEGORY = 'category';
    public const PLACEHOLDER = 'placeholder';
    public const TITLE = 'title';
    public const ORIGIN = 'origin';
    public const ON = 'on';

    public const INVALID_KIND = 'kind';
    public const INVALID_ORIGIN = 'origin';

    /**
     * The rule a save is asked to store
     *
     * @param array<mixed> $body
     * @return Submission
     * @throws InvalidWizardRequestException
     */
    public function save(array $body): array
    {
        $id = $this->optionalId($body);
        $kind = $this->kind($body);
        if ($id === null && !$kind->isOffered()) {
            throw new InvalidWizardRequestException(
                self::INVALID_KIND,
                'The blocking rules page adds scripts and embeds, not inline scripts.'
            );
        }

        return [
            'id' => $id,
            'kind' => $kind,
            'label' => $this->text($body, self::NAME),
            'patterns' => $this->patterns($body),
            'category' => $this->categoryCode($body),
            'placeholder' => $this->flag($body, self::PLACEHOLDER, true),
            'title' => $this->optionalText($body, self::TITLE),
            'origin' => $this->origin($body),
        ];
    }

    /**
     * The rule and the state a toggle asks for
     *
     * @param array<mixed> $body
     * @return array{id: int, on: bool}
     * @throws InvalidWizardRequestException
     */
    public function toggle(array $body): array
    {
        return ['id' => $this->id($body), 'on' => $this->requiredFlag($body, self::ON)];
    }

    /**
     * The rule and the category a category change asks for
     *
     * @param array<mixed> $body
     * @return array{id: int, category: string}
     * @throws InvalidWizardRequestException
     */
    public function category(array $body): array
    {
        return ['id' => $this->id($body), 'category' => $this->categoryCode($body)];
    }

    /**
     * The rule a delete asks for
     *
     * @param array<mixed> $body
     * @return int
     * @throws InvalidWizardRequestException
     */
    public function id(array $body): int
    {
        return $this->optionalId($body) ?? $this->refuseBody('needs "id" as a rule id');
    }

    /**
     * The rule id of a body; null when it names none
     *
     * @param array<mixed> $body
     * @return int|null
     * @throws InvalidWizardRequestException
     */
    private function optionalId(array $body): ?int
    {
        $id = $body[self::ID] ?? null;
        if ($id === null) {
            return null;
        }
        if (!is_int($id) || $id < 1) {
            $this->refuseBody('needs "id" as a rule id');
        }

        return $id;
    }

    /**
     * The kind of rule a save names
     *
     * @param array<mixed> $body
     * @return RuleKind
     * @throws InvalidWizardRequestException
     */
    private function kind(array $body): RuleKind
    {
        $kind = $body[self::KIND] ?? null;

        return (is_string($kind) ? RuleKind::tryFrom($kind) : null)
            ?? throw new InvalidWizardRequestException(
                self::INVALID_KIND,
                'The blocking rule names a kind the page does not know.'
            );
    }

    /**
     * How the rule being added came to be
     *
     * @param array<mixed> $body
     * @return RuleOrigin
     * @throws InvalidWizardRequestException
     */
    private function origin(array $body): RuleOrigin
    {
        $origin = $body[self::ORIGIN] ?? RuleOrigin::Hand->value;
        $read = is_string($origin) ? RuleOrigin::tryFrom($origin) : null;
        if ($read !== RuleOrigin::Hand && $read !== RuleOrigin::Observed) {
            throw new InvalidWizardRequestException(
                self::INVALID_ORIGIN,
                'The blocking rules page adds rules by hand or from a host the storefront reported.'
            );
        }

        return $read;
    }

    /**
     * The addresses of a save
     *
     * @param array<mixed> $body
     * @return list<string>
     * @throws InvalidWizardRequestException
     */
    private function patterns(array $body): array
    {
        $patterns = $body[self::PATTERNS] ?? null;
        if (!is_array($patterns) || !array_is_list($patterns)) {
            $this->refuseBody('needs "patterns" as a list');
        }
        $read = [];
        foreach ($patterns as $pattern) {
            if (!is_string($pattern)) {
                $this->refuseBody('needs every pattern as text');
            }
            $read[] = $pattern;
        }

        return $read;
    }

    /**
     * The category code of a body
     *
     * @param array<mixed> $body
     * @return string
     * @throws InvalidWizardRequestException
     */
    private function categoryCode(array $body): string
    {
        $category = $body[self::CATEGORY] ?? null;
        if (!is_string($category) || $category === '') {
            $this->refuseBody('needs "category" as a category code');
        }

        return $category;
    }

    /**
     * A text field of a body
     *
     * @param array<mixed> $body
     * @param string $field
     * @return string
     * @throws InvalidWizardRequestException
     */
    private function text(array $body, string $field): string
    {
        $text = $body[$field] ?? null;
        if (!is_string($text)) {
            $this->refuseBody('needs "' . $field . '" as text');
        }

        return $text;
    }

    /**
     * A text field a body may leave out: empty then
     *
     * @param array<mixed> $body
     * @param string $field
     * @return string
     * @throws InvalidWizardRequestException
     */
    private function optionalText(array $body, string $field): string
    {
        return array_key_exists($field, $body) ? $this->text($body, $field) : '';
    }

    /**
     * A flag a body may leave out: the default then
     *
     * @param array<mixed> $body
     * @param string $field
     * @param bool $default
     * @return bool
     * @throws InvalidWizardRequestException
     */
    private function flag(array $body, string $field, bool $default): bool
    {
        return array_key_exists($field, $body) ? $this->requiredFlag($body, $field) : $default;
    }

    /**
     * A flag a body must have
     *
     * @param array<mixed> $body
     * @param string $field
     * @return bool
     * @throws InvalidWizardRequestException
     */
    private function requiredFlag(array $body, string $field): bool
    {
        $flag = $body[$field] ?? null;
        if (!is_bool($flag)) {
            $this->refuseBody('needs "' . $field . '" as true or false');
        }

        return $flag;
    }

    /**
     * Refuse a body of the wrong shape
     *
     * @param string $problem
     * @return never
     * @throws InvalidWizardRequestException
     */
    private function refuseBody(string $problem): never
    {
        throw new InvalidWizardRequestException(
            InvalidWizardRequestException::REASON_BODY,
            'The blocking rules request ' . $problem . '.'
        );
    }
}
