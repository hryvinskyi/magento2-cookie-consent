<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Wizard\Item;

use Hryvinskyi\AdminSetupWizard\Api\Exception\InvalidWizardRequestException;
use Hryvinskyi\CookieConsent\Api\CategoryBatchSaveInterface;
use Hryvinskyi\CookieConsent\Api\Exception\CategoryBatchException;
use Hryvinskyi\CookieConsent\Api\Exception\InvalidRevisionException;

/**
 * Saves the categories item: every category the body names, in one batch
 *
 * The categories are stored together or not at all, and the policy revision is raised at most once, only when the
 * offered set changes, so the same body sent again changes nothing and raises nothing. The answer is the item's new
 * slice with the categories it refused: `{"categories", "revision", "refused": [{"code", "reason", "message"}]}`.
 * A refused category refuses the whole batch, so the slice is then the one stored before; the reason is the category
 * rule's (`name_invalid`, `code_taken`, ...) or `unknown_category`, and `message` is null: the step words the reason.
 * A batch that would raise a revision that can go no higher is refused whole as `exhausted`.
 *
 * @phpstan-import-type CategoryRow from CategoriesSlice
 * @phpstan-type Refusal array{code: string, reason: string, message: null}
 */
class CategoriesSave
{
    /**
     * @param CategoryEdits $edits
     * @param CategoryBatchSaveInterface $batchSave
     * @param CategoriesSlice $slice
     */
    public function __construct(
        private readonly CategoryEdits $edits,
        private readonly CategoryBatchSaveInterface $batchSave,
        private readonly CategoriesSlice $slice
    ) {
    }

    /**
     * Store the categories the body names and answer the new slice
     *
     * @param array<mixed> $body the decoded request body
     * @return array{categories: list<CategoryRow>, revision: int, refused: list<Refusal>}
     * @throws InvalidWizardRequestException the body is not of the item's shape, or the revision can go no higher
     */
    public function save(array $body): array
    {
        try {
            $categories = $this->edits->categories($body);
            if ($categories !== []) {
                $this->batchSave->saveAll($categories);
            }
            $refused = [];
        } catch (CategoryEditRefusedException $refusal) {
            $refused = [$this->refusal($refusal->getCategoryCode(), $refusal->getReason())];
        } catch (CategoryBatchException $refusal) {
            $refused = [$this->refusal($refusal->getCategoryCode(), $refusal->getReason()->value)];
        } catch (InvalidRevisionException $refusal) {
            throw new InvalidWizardRequestException(
                $refusal->getReason()->value,
                'The categories cannot be saved: the revision cannot be raised.',
                $refusal
            );
        }

        return $this->slice->state() + ['refused' => $refused];
    }

    /**
     * A refused category as the answer names it
     *
     * @param string $code
     * @param string $reason
     * @return Refusal
     */
    private function refusal(string $code, string $reason): array
    {
        return ['code' => $code, 'reason' => $reason, 'message' => null];
    }
}
