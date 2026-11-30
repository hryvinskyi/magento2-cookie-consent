<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Admin\Declaration;

use Hryvinskyi\AdminSetupWizard\Api\Exception\InvalidWizardRequestException;
use Hryvinskyi\CookieConsent\Api\CategoryEditingInterface;
use Hryvinskyi\CookieConsent\Api\Exception\CategoryInUseException;
use Hryvinskyi\CookieConsent\Api\Exception\CategoryOrderException;
use Hryvinskyi\CookieConsent\Api\Exception\CategoryRuleException;
use Hryvinskyi\CookieConsent\Api\Exception\InvalidRevisionException;
use Magento\Framework\Exception\NoSuchEntityException;

/**
 * Runs the Declaration page's category writes and answers each the same way
 *
 * Every body names the scope whose texts the page shows (`store`). The answer is the categories as that scope lists
 * them after the write, the current revision, the code of the category written (null for a reorder and after a
 * refusal), and the refusal, if any: `{"categories", "revision": {"current", "since"}, "code", "refused"}`. A write
 * the rules refuse is part of the answer, not a failure: `refused` is `{"reason", "trackers", "rules"}`, the reason
 * one of the category rules' (`name_invalid`, `in_use`…), the order's (`order_missing`…), the revision's
 * (`exhausted`), or `unknown_category`; the counts say what still names a category a delete was refused for. The page
 * words the reason. A body of the wrong shape is refused whole and answers 400.
 *
 * @phpstan-import-type Row from CategoryRowsPresenter
 * @phpstan-type Refusal array{reason: string, trackers: int, rules: int}
 * @phpstan-type Answer array{categories: list<Row>, revision: array{current: int, since: string|null},
 *     code: string|null, refused: Refusal|null}
 */
class CategoryWrites
{
    /** The reason a write names a category that is not stored */
    public const UNKNOWN_CATEGORY = 'unknown_category';

    /**
     * @param CategoryEditingInterface $editing
     * @param CategoryListing $listing
     * @param DeclarationRequest $request
     */
    public function __construct(
        private readonly CategoryEditingInterface $editing,
        private readonly CategoryListing $listing,
        private readonly DeclarationRequest $request
    ) {
    }

    /**
     * Add a category: `{"store", "name", "description"}`
     *
     * @param array<mixed> $body
     * @return Answer
     * @throws InvalidWizardRequestException
     */
    public function add(array $body): array
    {
        $name = $this->request->text($body, DeclarationRequest::NAME);
        $description = $this->request->text($body, DeclarationRequest::DESCRIPTION);

        return $this->answer(
            $this->request->store($body),
            fn (): string => $this->editing->add($name, $description)->getCode()
        );
    }

    /**
     * Type a category's texts for the scope: `{"store", "code", "name", "description"}`
     *
     * @param array<mixed> $body
     * @return Answer
     * @throws InvalidWizardRequestException
     */
    public function texts(array $body): array
    {
        $store = $this->request->store($body);
        $code = $this->request->code($body);
        $name = $this->request->text($body, DeclarationRequest::NAME);
        $description = $this->request->text($body, DeclarationRequest::DESCRIPTION);

        return $this->answer(
            $store,
            fn (): string => $this->editing->setTexts($code, $store, $name, $description)->getCode()
        );
    }

    /**
     * Offer a category or stop offering it: `{"store", "code", "offered"}`
     *
     * @param array<mixed> $body
     * @return Answer
     * @throws InvalidWizardRequestException
     */
    public function offered(array $body): array
    {
        $code = $this->request->code($body);
        $offered = $this->request->offered($body);

        return $this->answer(
            $this->request->store($body),
            fn (): string => $this->editing->setOffered($code, $offered)->getCode()
        );
    }

    /**
     * Put the categories in a new order: `{"store", "codes"}`
     *
     * @param array<mixed> $body
     * @return Answer
     * @throws InvalidWizardRequestException
     */
    public function reorder(array $body): array
    {
        $codes = $this->request->codes($body);

        return $this->answer($this->request->store($body), function () use ($codes): ?string {
            $this->editing->reorder($codes);

            return null;
        });
    }

    /**
     * Delete a category: `{"store", "code"}`
     *
     * @param array<mixed> $body
     * @return Answer
     * @throws InvalidWizardRequestException
     */
    public function delete(array $body): array
    {
        $code = $this->request->code($body);

        return $this->answer($this->request->store($body), function () use ($code): string {
            $this->editing->delete($code);

            return $code;
        });
    }

    /**
     * Run a write and answer the categories after it, with its refusal if it was refused
     *
     * @param int $storeId the scope the categories are listed for
     * @param callable():(string|null) $write returns the code of the category written
     * @return Answer
     */
    private function answer(int $storeId, callable $write): array
    {
        $code = null;
        $refused = null;
        try {
            $code = $write();
        } catch (CategoryInUseException $refusal) {
            $refused = $this->refusal(
                $refusal->getReason()->value,
                $refusal->getTrackerCount(),
                $refusal->getRuleCount()
            );
        } catch (CategoryRuleException $refusal) {
            $refused = $this->refusal($refusal->getReason()->value);
        } catch (CategoryOrderException $refusal) {
            $refused = $this->refusal($refusal->getReason()->value);
        } catch (InvalidRevisionException $refusal) {
            $refused = $this->refusal($refusal->getReason()->value);
        } catch (NoSuchEntityException) {
            $refused = $this->refusal(self::UNKNOWN_CATEGORY);
        }

        return $this->listing->of($storeId) + ['code' => $code, 'refused' => $refused];
    }

    /**
     * A refusal as the answer names it
     *
     * @param string $reason
     * @param int $trackers
     * @param int $rules
     * @return Refusal
     */
    private function refusal(string $reason, int $trackers = 0, int $rules = 0): array
    {
        return ['reason' => $reason, 'trackers' => $trackers, 'rules' => $rules];
    }
}
