<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Wizard\Item;

use Hryvinskyi\AdminSetupWizard\Api\Exception\InvalidWizardRequestException;
use Hryvinskyi\CookieConsent\Api\Data\RuleTarget;

/**
 * Reads the blocking item's save body into the rules it asks to store, and names a new rule by its key
 *
 * The body is `{"rules": [{"id" | "key", "title", "kind", "addresses", "category", "active", "placeholder"}]}`, with
 * an optional `provider` (who serves what the rule holds back). `id` marks a stored rule, `key` a new one. A new
 * rule's key is its kind, a colon and its first address trimmed and lower-cased: the step derives it the same way,
 * so a rule sent again is recognised by its kind and first address rather than added twice. Only the shape is
 * checked here; an empty address, an unknown category and every other rule of a blocking rule are the repository's.
 *
 * @phpstan-type RuleEdit array{
 *     id: int|null,
 *     key: string|null,
 *     title: string,
 *     target: RuleTarget,
 *     addresses: list<string>,
 *     category: string,
 *     active: bool,
 *     placeholder: bool,
 *     provider: string|null
 * }
 */
class BlockingEdits
{
    private const RULES = 'rules';
    private const KEY_SEPARATOR = ':';

    /**
     * @param RuleKinds $kinds
     */
    public function __construct(private readonly RuleKinds $kinds)
    {
    }

    /**
     * The rules the body asks to store, in the order sent
     *
     * @param array<mixed> $body the decoded request body
     * @return list<RuleEdit>
     * @throws InvalidWizardRequestException the body is not of the item's shape (reason `body`)
     */
    public function rules(array $body): array
    {
        $rows = $body[self::RULES] ?? [];
        if (!is_array($rows) || !array_is_list($rows)) {
            $this->refuse('holds "rules" that are not a list');
        }

        $rules = [];
        foreach ($rows as $row) {
            if (!is_array($row)) {
                $this->refuse('holds a rule that is not an object');
            }
            $rules[] = $this->rule($row);
        }

        return $rules;
    }

    /**
     * The key of a new rule: its kind and its first address, trimmed and lower-cased
     *
     * @param RuleTarget $target
     * @param list<string> $addresses
     * @return string
     */
    public function keyFor(RuleTarget $target, array $addresses): string
    {
        return $this->kinds->kindOf($target) . self::KEY_SEPARATOR . mb_strtolower(trim($addresses[0] ?? ''));
    }

    /**
     * One rule of the body
     *
     * @param array<mixed> $row
     * @return RuleEdit
     * @throws InvalidWizardRequestException
     */
    private function rule(array $row): array
    {
        $id = $row['id'] ?? null;
        $key = $row['key'] ?? null;
        $isStored = is_int($id) && $id > 0 && $key === null;
        $isNew = $id === null && is_string($key) && $key !== '';
        if (!$isStored && !$isNew) {
            $this->refuse('holds a rule that is marked neither by an id nor by a key');
        }

        $kind = $row['kind'] ?? null;
        $target = is_string($kind) ? $this->kinds->targetOf($kind) : null;
        if ($target === null) {
            $this->refuse('holds a rule of a kind there is none of');
        }

        $provider = $row['provider'] ?? null;
        if ($provider !== null && !is_string($provider)) {
            $this->refuse('holds a rule whose "provider" is not text');
        }

        return [
            'id' => $isStored ? $id : null,
            'key' => $isNew ? $key : null,
            'title' => $this->text($row, 'title'),
            'target' => $target,
            'addresses' => $this->addresses($row),
            'category' => $this->text($row, 'category'),
            'active' => $this->flag($row, 'active'),
            'placeholder' => $this->flag($row, 'placeholder'),
            'provider' => $provider,
        ];
    }

    /**
     * The rule's addresses, as sent
     *
     * @param array<mixed> $row
     * @return list<string>
     * @throws InvalidWizardRequestException
     */
    private function addresses(array $row): array
    {
        $addresses = $row['addresses'] ?? null;
        if (!is_array($addresses) || !array_is_list($addresses)) {
            $this->refuse('holds a rule whose "addresses" are not a list');
        }
        $texts = [];
        foreach ($addresses as $address) {
            if (!is_string($address)) {
                $this->refuse('holds a rule with an address that is not text');
            }
            $texts[] = $address;
        }

        return $texts;
    }

    /**
     * A text field of the rule
     *
     * @param array<mixed> $row
     * @param string $field
     * @return string
     * @throws InvalidWizardRequestException
     */
    private function text(array $row, string $field): string
    {
        $value = $row[$field] ?? null;
        if (!is_string($value)) {
            $this->refuse('holds a rule whose "' . $field . '" is not text');
        }

        return $value;
    }

    /**
     * A yes/no field of the rule
     *
     * @param array<mixed> $row
     * @param string $field
     * @return bool
     * @throws InvalidWizardRequestException
     */
    private function flag(array $row, string $field): bool
    {
        $value = $row[$field] ?? null;
        if (!is_bool($value)) {
            $this->refuse('holds a rule whose "' . $field . '" is not true or false');
        }

        return $value;
    }

    /**
     * Refuse the body
     *
     * @param string $problem
     * @return never
     * @throws InvalidWizardRequestException
     */
    private function refuse(string $problem): never
    {
        throw new InvalidWizardRequestException(
            InvalidWizardRequestException::REASON_BODY,
            'The blocking save ' . $problem . '.'
        );
    }
}
