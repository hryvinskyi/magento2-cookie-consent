<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Unit\Model\Config\Backend;

use Hryvinskyi\CookieConsent\Api\Data\RevisionCause;
use Hryvinskyi\CookieConsent\Model\Config\Backend\Revision;
use Hryvinskyi\CookieConsent\Test\Unit\Fake\ScopeConfigFake;
use Hryvinskyi\CookieConsent\Test\Unit\Model\Config\Backend\Fake\RecordingPolicyRevision;
use Magento\Framework\Exception\ValidatorException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * The revision field shows the current revision, raises it once for a higher number, refuses a lower one or one that
 * is not a whole number, and never lets its row be written
 */
class RevisionTest extends TestCase
{
    use BackendModelCollaborators;

    public function testItShowsTheCurrentRevisionWhateverIsStored(): void
    {
        $model = $this->model(new RecordingPolicyRevision(4));
        $model->setValue('99');

        $model->afterLoad();

        self::assertSame('4', $model->getValue());
    }

    public function testAHigherNumberRaisesTheRevisionExactlyOnceFromTheOneReadAndStoresNothing(): void
    {
        $revision = new RecordingPolicyRevision(4);
        $model = $this->model($revision);
        $model->setValue('9');

        $model->beforeSave();

        self::assertSame([RevisionCause::Manual], $revision->raises);
        self::assertSame([4], $revision->seen);
        self::assertSame(5, $revision->current(), 'The raise claims the number after the one read, not the one typed.');
        self::assertFalse($model->isSaveAllowed());
    }

    public function testARaiseAnotherSaveMadeInBetweenIsNotRepeated(): void
    {
        $revision = new RecordingPolicyRevision(4);
        $revision->raisedMeanwhile = true;
        $model = $this->model($revision);
        $model->setValue('9');

        $model->beforeSave();

        self::assertSame([], $revision->raises);
        self::assertSame([4], $revision->seen);
        self::assertSame(5, $revision->current());
        self::assertFalse($model->isSaveAllowed());
    }

    public function testTheNextNumberRaisesOnce(): void
    {
        $revision = new RecordingPolicyRevision(4);
        $model = $this->model($revision);
        $model->setValue(' 5 ');

        $model->beforeSave();

        self::assertSame([RevisionCause::Manual], $revision->raises);
        self::assertSame([4], $revision->seen);
        self::assertFalse($model->isSaveAllowed());
    }

    public function testTheSameNumberDoesNothingAndStoresNothing(): void
    {
        $revision = new RecordingPolicyRevision(4);
        $model = $this->model($revision);
        $model->setValue('4');

        $model->beforeSave();

        self::assertSame([], $revision->raises);
        self::assertSame([], $revision->seen);
        self::assertFalse($model->isSaveAllowed());
    }

    public function testALowerNumberIsRefusedWithTheCurrentOne(): void
    {
        $revision = new RecordingPolicyRevision(4);
        $model = $this->model($revision);
        $model->setValue('3');

        try {
            $model->beforeSave();
            self::fail('A lower revision must be refused.');
        } catch (ValidatorException $e) {
            self::assertSame('The revision can only go up. It is 4 now.', $e->getMessage());
        }
        self::assertSame([], $revision->raises);
        self::assertFalse($model->isSaveAllowed());
    }

    /**
     * @return array<string, array{mixed}>
     */
    public static function notWholeNumbers(): array
    {
        return [
            'empty' => [''],
            'only whitespace' => ['  '],
            'a fraction' => ['4.5'],
            'a negative number' => ['-5'],
            'a sign' => ['+5'],
            'words' => ['five'],
            'an exponent' => ['5e1'],
            'nothing' => [null],
            'an array' => [['5']],
        ];
    }

    #[DataProvider('notWholeNumbers')]
    public function testAValueThatIsNotAWholeNumberIsRefused(mixed $value): void
    {
        $revision = new RecordingPolicyRevision(4);
        $model = $this->model($revision);
        $model->setData('value', $value);

        try {
            $model->beforeSave();
            self::fail('A value that is not a whole number must be refused.');
        } catch (ValidatorException $e) {
            self::assertSame('The revision must be a whole number.', $e->getMessage());
        }
        self::assertSame([], $revision->raises);
        self::assertFalse($model->isSaveAllowed());
    }

    public function testARaiseTheHistoryRefusesIsWordedForThePersonSaving(): void
    {
        $model = $this->model(new RecordingPolicyRevision(4, exhausted: true));
        $model->setValue('5');

        $this->expectException(ValidatorException::class);
        $this->expectExceptionMessage('The revision cannot be raised any further.');

        $model->beforeSave();
    }

    private function model(RecordingPolicyRevision $revision): Revision
    {
        return new Revision(
            $this->context(),
            $this->registry(),
            new ScopeConfigFake(),
            $this->cacheTypes(),
            $revision,
            $revision
        );
    }
}
