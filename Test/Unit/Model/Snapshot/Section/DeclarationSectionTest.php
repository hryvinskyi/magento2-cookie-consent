<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Unit\Model\Snapshot\Section;

use Hryvinskyi\CookieConsent\Api\Data\StorageKind;
use Hryvinskyi\CookieConsent\Model\Declaration\TrackerFields;
use Hryvinskyi\CookieConsent\Model\Snapshot\CanonicalJson;
use Hryvinskyi\CookieConsent\Model\Snapshot\Section\DeclarationSection;
use Hryvinskyi\CookieConsent\Test\Unit\Model\Declaration\Fake\DeclarationBuilderFake;
use Hryvinskyi\CookieConsent\Test\Unit\Model\Declaration\Fake\DeclarationCategoryFactoryFake;
use Hryvinskyi\CookieConsent\Test\Unit\Model\Declaration\Fake\DeclarationDataFactoryFake;
use Hryvinskyi\CookieConsent\Test\Unit\Model\Declaration\Fake\DeclarationTrackerFactoryFake;
use PHPUnit\Framework\TestCase;

/**
 * The declaration's section is lists of the categories' codes and trackers, built for the store asked about by the
 * uncached builder, and its canonical bytes are fixed
 */
class DeclarationSectionTest extends TestCase
{
    public function testTheSectionOfASmallDeclarationIsTheseBytes(): void
    {
        $trackers = new DeclarationTrackerFactoryFake();
        $categories = new DeclarationCategoryFactoryFake();
        $builder = new DeclarationBuilderFake((new DeclarationDataFactoryFake())->create([
            $categories->create('necessary', true, 'Necessary', 'Always on', [
                $trackers->create('form_key', StorageKind::Cookie, 'Magento', '', 'Protects forms.', '1 day'),
            ]),
            $categories->create('statistics', false, 'Statistics', '', [
                $trackers->create(
                    '_ga*',
                    StorageKind::Cookie,
                    'Analytics "Inc"',
                    'https://analytics.example/privacy',
                    'Counts visits — für Sie.',
                    '2 years'
                ),
                $trackers->create('_cc_seen', StorageKind::LocalStorage, '', '', '', ''),
            ]),
            $categories->create('marketing', false, 'Marketing', '', []),
        ]));
        $section = new DeclarationSection($builder, new TrackerFields($trackers));

        $content = $section->build(5);

        self::assertSame('declaration', $section->getCode());
        self::assertSame([5], $builder->builds);
        self::assertSame(
            '{"categories":['
            . '{"code":"necessary","trackers":[{"kind":"cookie","pattern":"form_key","provider":"Magento",'
            . '"providerUrl":"","purpose":"Protects forms.","retention":"1 day"}]},'
            . '{"code":"statistics","trackers":['
            . '{"kind":"cookie","pattern":"_ga*","provider":"Analytics \"Inc\"",'
            . '"providerUrl":"https://analytics.example/privacy","purpose":"Counts visits — für Sie.",'
            . '"retention":"2 years"},'
            . '{"kind":"local_storage","pattern":"_cc_seen","provider":"","providerUrl":"","purpose":"",'
            . '"retention":""}]},'
            . '{"code":"marketing","trackers":[]}]}',
            (new CanonicalJson())->encode($content)
        );
    }

    public function testADeclarationThatCannotBeBuiltFailsTheSection(): void
    {
        $failure = new \RuntimeException('The store cannot be entered.');
        $builder = new DeclarationBuilderFake((new DeclarationDataFactoryFake())->create([]), $failure);
        $section = new DeclarationSection($builder, new TrackerFields(new DeclarationTrackerFactoryFake()));

        $this->expectExceptionObject($failure);

        $section->build(1);
    }
}
