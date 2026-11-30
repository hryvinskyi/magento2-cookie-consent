<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Unit\Model\Snapshot;

use Hryvinskyi\CookieConsent\Api\Data\ConsentModel;
use Hryvinskyi\CookieConsent\Model\Policy\PolicyFields;
use Hryvinskyi\CookieConsent\Model\Snapshot\Section\PolicySection;
use Hryvinskyi\CookieConsent\Test\Unit\Fake\PolicyBuilderFake;
use Hryvinskyi\CookieConsent\Test\Unit\Fake\PolicyCategoryFactoryFake;
use Hryvinskyi\CookieConsent\Test\Unit\Fake\PolicyFactoryFake;
use PHPUnit\Framework\TestCase;

/**
 * The policy's section is the policy's content, built for the store asked about, and reads back as an equal policy
 */
class PolicySectionTest extends TestCase
{
    public function testTheSectionIsThePolicysContentAndReadsBack(): void
    {
        $categories = new PolicyCategoryFactoryFake();
        $policy = (new PolicyFactoryFake())->create(ConsentModel::OptOut, 7, 31536000, [
            $categories->create('necessary', true, 'Necessary', 'Always on'),
            $categories->create('marketing', false, 'Marketing', ''),
        ]);
        $builder = new PolicyBuilderFake($policy);
        $fields = new PolicyFields(new PolicyFactoryFake(), $categories);
        $section = new PolicySection($builder, $fields);

        $content = $section->build(5);

        self::assertSame('policy', $section->getCode());
        self::assertSame([5], $builder->builds);
        self::assertSame(
            [
                'model' => 'opt_out',
                'revision' => 7,
                'lifetime' => 31536000,
                'categories' => [
                    ['code' => 'necessary', 'essential' => true, 'name' => 'Necessary', 'description' => 'Always on'],
                    ['code' => 'marketing', 'essential' => false, 'name' => 'Marketing', 'description' => ''],
                ],
            ],
            $content
        );
        $read = $fields->read($content, str_repeat('f', 64));
        self::assertNotNull($read);
        self::assertSame($content, $fields->write($read));
        self::assertSame(str_repeat('f', 64), $read->getHash());
    }
}
