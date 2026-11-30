<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Wizard\Item;

use Hryvinskyi\AdminSetupWizard\Api\Exception\InvalidWizardRequestException;

/**
 * Reads the trackers item's save body into the three kinds of change it asks for
 *
 * The body is `{"declared": [{"id", "category"}], "known": ["<key>"], "classify": [{"id", "category", "purpose",
 * "provider", "keptFor"}]}`; a list left out is empty, and `provider` and `keptFor` may be left out of a
 * classification. Only the shape is checked here: whether a category exists, a text fits or a tracker may move is
 * for the tracker rules when each change is stored.
 *
 * @phpstan-type CategoryEdit array{id: int, category: string}
 * @phpstan-type Classification array{id: int, category: string, purpose: string, provider: string, keptFor: string}
 * @phpstan-type Edits array{declared: list<CategoryEdit>, known: list<string>, classify: list<Classification>}
 */
class TrackerEdits
{
    private const DECLARED = 'declared';
    private const KNOWN = 'known';
    private const CLASSIFY = 'classify';
    private const ID = 'id';
    private const CATEGORY = 'category';
    private const PURPOSE = 'purpose';
    private const PROVIDER = 'provider';
    private const KEPT_FOR = 'keptFor';

    /**
     * The changes the body asks for, each list in the order sent
     *
     * @param array<mixed> $body the decoded request body
     * @return Edits
     * @throws InvalidWizardRequestException the body is not of the item's shape (reason `body`)
     */
    public function edits(array $body): array
    {
        $declared = [];
        foreach ($this->rows($body, self::DECLARED) as $row) {
            $declared[] = ['id' => $this->id($row), 'category' => $this->text($row, self::CATEGORY)];
        }

        $known = [];
        foreach ($this->rows($body, self::KNOWN) as $key) {
            if (!is_string($key) || $key === '') {
                $this->refuse('names a known tracker by something other than its key');
            }
            $known[] = $key;
        }

        $classify = [];
        foreach ($this->rows($body, self::CLASSIFY) as $row) {
            $classify[] = [
                'id' => $this->id($row),
                'category' => $this->text($row, self::CATEGORY),
                'purpose' => $this->text($row, self::PURPOSE),
                'provider' => $this->text($row, self::PROVIDER, ''),
                'keptFor' => $this->text($row, self::KEPT_FOR, ''),
            ];
        }

        return ['declared' => $declared, 'known' => $known, 'classify' => $classify];
    }

    /**
     * One list of the body; empty when the body leaves it out
     *
     * @param array<mixed> $body
     * @param string $name
     * @return list<mixed>
     * @throws InvalidWizardRequestException
     */
    private function rows(array $body, string $name): array
    {
        $rows = $body[$name] ?? [];
        if (!is_array($rows) || !array_is_list($rows)) {
            $this->refuse('holds a "' . $name . '" that is not a list');
        }

        return $rows;
    }

    /**
     * The row's id: a positive whole number
     *
     * @param mixed $row
     * @return int
     * @throws InvalidWizardRequestException
     */
    private function id(mixed $row): int
    {
        $id = is_array($row) ? ($row[self::ID] ?? null) : null;
        if (!is_int($id) || $id < 1) {
            $this->refuse('holds a row without a valid id');
        }

        return $id;
    }

    /**
     * A text field of the row; the default when the row leaves it out and one is given
     *
     * @param mixed $row
     * @param string $field
     * @param string|null $default null when the field is required
     * @return string
     * @throws InvalidWizardRequestException
     */
    private function text(mixed $row, string $field, ?string $default = null): string
    {
        $value = is_array($row) ? ($row[$field] ?? $default) : null;
        if (!is_string($value)) {
            $this->refuse('holds a row whose "' . $field . '" is not text');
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
            'The trackers save ' . $problem . '.'
        );
    }
}
