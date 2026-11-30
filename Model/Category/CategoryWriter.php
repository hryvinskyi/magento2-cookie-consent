<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Category;

use Hryvinskyi\CookieConsent\Api\Data\CategoryInterface;
use Hryvinskyi\CookieConsent\Api\Data\RevisionCause;
use Hryvinskyi\CookieConsent\Api\Exception\CategoryBatchException;
use Hryvinskyi\CookieConsent\Api\Exception\CategoryRuleException;
use Hryvinskyi\CookieConsent\Api\Exception\CategoryRuleReason;
use Hryvinskyi\CookieConsent\Api\Exception\InvalidRevisionException;
use Hryvinskyi\CookieConsent\Api\PolicyChangeInterface;
use Hryvinskyi\CookieConsent\Api\PolicyRevisionInterface;
use Hryvinskyi\CookieConsent\Model\ResourceModel\Category as CategoryResource;
use Magento\Framework\Exception\AlreadyExistsException;
use Magento\Framework\Exception\CouldNotDeleteException;
use Magento\Framework\Exception\CouldNotSaveException;
use Magento\Framework\Model\AbstractModel;
use Magento\Framework\Phrase;

/**
 * Writes categories through the category resource, on its connection's transaction
 *
 * The revision is raised here and not by a model event, which would also fire for the installation's seed and for
 * every other path that saves a model. A unique-key refusal of a code is reported as the code being taken, naming
 * the category, not as a storage failure: two writes of one new code can pass their checks together.
 */
class CategoryWriter implements CategoryWriterInterface
{
    /**
     * @param CategoryResource $resource
     * @param PolicyRevisionInterface $revision
     * @param PolicyChangeInterface $policyChange
     */
    public function __construct(
        private readonly CategoryResource $resource,
        private readonly PolicyRevisionInterface $revision,
        private readonly PolicyChangeInterface $policyChange
    ) {
    }

    /**
     * @inheritDoc
     */
    public function save(callable $plan): void
    {
        $models = [];
        $ids = [];
        $this->resource->beginTransaction();
        try {
            $write = $plan();
            $models = $this->models($write['categories']);
            foreach ($models as $model) {
                $ids[] = $model->getId();
            }
            foreach ($models as $model) {
                $this->saveOne($model);
            }
            $this->raise($write['cause'], $write['detail']);
            $this->resource->commit();
        } catch (CategoryRuleException | InvalidRevisionException | CouldNotSaveException $e) {
            $this->undo($models, $ids);
            throw $e;
        } catch (\Exception $e) {
            $this->undo($models, $ids);
            throw new CouldNotSaveException($this->saveFailure($models), $e);
        }
        $this->policyChange->announce();
    }

    /**
     * @inheritDoc
     */
    public function delete(CategoryInterface $category, ?RevisionCause $cause): void
    {
        $code = $category->getCode();
        if (!$category instanceof AbstractModel) {
            throw new CouldNotDeleteException(__('The cookie category "%1" could not be deleted.', $code));
        }

        $this->resource->beginTransaction();
        try {
            $this->resource->delete($category);
            $this->raise($cause, $code);
            $this->resource->commit();
        } catch (InvalidRevisionException $e) {
            $this->resource->rollBack();
            throw $e;
        } catch (\Exception $e) {
            $this->resource->rollBack();
            throw new CouldNotDeleteException(__('The cookie category "%1" could not be deleted.', $code), $e);
        }
        $this->policyChange->announce();
    }

    /**
     * The categories as the models the resource stores, refusing one the category factory did not create
     *
     * @param list<CategoryInterface> $categories
     * @return list<AbstractModel&CategoryInterface>
     * @throws CouldNotSaveException
     */
    private function models(array $categories): array
    {
        $models = [];
        foreach ($categories as $category) {
            if (!$category instanceof AbstractModel) {
                throw new CouldNotSaveException(__(
                    'The cookie category "%1" could not be saved: it was not created by the category factory.',
                    $category->getCode()
                ));
            }
            $models[] = $category;
        }

        return $models;
    }

    /**
     * Store one category and its texts
     *
     * @param AbstractModel&CategoryInterface $model
     * @return void
     * @throws CategoryBatchException the code is taken
     * @throws \Exception the storage failed
     */
    private function saveOne(AbstractModel&CategoryInterface $model): void
    {
        try {
            $this->resource->save($model);
        } catch (AlreadyExistsException) {
            throw new CategoryBatchException($model->getCode(), CategoryRuleReason::CodeTaken);
        }
    }

    /**
     * Raise the policy revision once, when the write changes the set of active categories
     *
     * @param RevisionCause|null $cause null when the write changes nothing a visitor was asked about
     * @param string $detail
     * @return void
     * @throws InvalidRevisionException
     */
    private function raise(?RevisionCause $cause, string $detail): void
    {
        if ($cause !== null) {
            $this->revision->raise($cause, $detail);
        }
    }

    /**
     * Roll the write back, and leave every category as unsaved as it was before
     *
     * @param list<AbstractModel&CategoryInterface> $models
     * @param list<int|null> $ids each category's id before the write; null for a new one
     * @return void
     */
    private function undo(array $models, array $ids): void
    {
        $this->resource->rollBack();
        foreach ($models as $index => $model) {
            if (($ids[$index] ?? null) === null) {
                $model->setId(null);
            }
            $model->setHasDataChanges(true);
        }
    }

    /**
     * What a person is told when the storage failed: the category's code when there is one
     *
     * @param list<AbstractModel&CategoryInterface> $models
     * @return Phrase
     */
    private function saveFailure(array $models): Phrase
    {
        return count($models) === 1
            ? __('The cookie category "%1" could not be saved.', $models[0]->getCode())
            : __('The cookie categories could not be saved.');
    }
}
