<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Unit\Model\Wizard;

use Hryvinskyi\CookieConsent\Api\Data\TextHelpAvailability;
use Hryvinskyi\CookieConsent\Api\Data\TextHelpPlace;
use Hryvinskyi\CookieConsent\Model\TextHelp\Availability;
use Hryvinskyi\CookieConsent\Model\Wizard\Section\LimitsSection;
use Hryvinskyi\CookieConsent\Model\Wizard\Section\LocalesSection;
use Hryvinskyi\CookieConsent\Model\Wizard\Section\TextHelpSection;
use Hryvinskyi\CookieConsent\Test\Unit\Model\Wizard\Fake\TextHelpFake;
use PHPUnit\Framework\TestCase;

/**
 * Each data section of the setup steps: the locale and language of every scope; the limits the saves check; and text
 * help, which is only there when something implements it and gives the step its words
 */
class DataSectionsTest extends TestCase
{
    use ConsentWizardScenario;

    /**
     * Every scope gets its locale and its language's name, in the order the scopes come
     *
     * @return void
     */
    public function testLocalesNameEachScopesLanguage(): void
    {
        $section = $this->localesSection();

        self::assertSame(LocalesSection::KEY, $section->getKey());
        self::assertSame(['default', 'website:1', 'store:1', 'store:2'], array_keys($section->getData()));
        self::assertSame(['locale' => 'de_DE', 'language' => 'German'], $section->getData()['store:2']);
    }

    /**
     * The category limits are the category rules', the code pattern the grammar's, and each banner text carries its
     * kind and that kind's length
     *
     * @return void
     */
    public function testLimitsAreTheSavesOwn(): void
    {
        $data = $this->limitsSection()->getData();

        self::assertSame(['name' => 100, 'description' => 1000, 'code' => '^[a-z][a-z0-9_]{0,31}$'], $data['category']);
        $texts = $data['texts'];
        self::assertIsArray($texts);
        self::assertSame(['kind' => 'banner_message', 'maxLength' => 1000], $texts['text_message'] ?? null);
        self::assertSame(['kind' => 'button_label', 'maxLength' => 60], $texts['text_choose'] ?? null);
        self::assertSame(LimitsSection::KEY, $this->limitsSection()->getKey());
    }

    /**
     * A banner text wired to a kind the core does not know fails the section, so it is left out rather than wrong;
     * without banner texts the map is still an object
     *
     * @return void
     */
    public function testLimitsRefuseAnUnknownKind(): void
    {
        self::assertSame('{}', json_encode((new LimitsSection())->getData()['texts']));

        $this->expectException(\InvalidArgumentException::class);
        (new LimitsSection(['text_title' => 'headline']))->getData();
    }

    /**
     * With nothing implementing text help the section is only `present: false`
     *
     * @return void
     */
    public function testTextHelpIsAbsentWithoutAnImplementation(): void
    {
        $textHelp = new TextHelpFake();
        $section = $this->textHelpSection($textHelp);

        $this->assertContract($section->getData(), 'textHelpAbsent');
        self::assertSame(TextHelpSection::KEY, $section->getKey());
        self::assertSame([], $textHelp->asked);
    }

    /**
     * Text help asks for the texts step's words and the translate action's availability; with no set-up route there
     * is no set-up link, and a paused action carries its reason
     *
     * @return void
     */
    public function testTextHelpGivesTheTextsStepsWordsAndTheTranslateAvailability(): void
    {
        $present = $this->presentTextHelp();
        $this->textHelpSection($present)->getData();
        self::assertSame(['place:setup_texts', 'action:translate'], $present->asked);

        $paused = new TextHelpFake(
            $this->presentTextHelp('')->presentation(TextHelpPlace::SetupTexts),
            new Availability(TextHelpAvailability::Paused, 'Today’s limit is reached.')
        );
        $data = $this->textHelpSection($paused)->getData();

        self::assertSame(
            ['state' => 'paused', 'reason' => 'Today’s limit is reached.', 'setUp' => null, 'link' => null],
            $data['availability'] ?? null
        );
        self::assertTrue($data['present']);
    }

    /**
     * A paused translation that offers a link carries it, its address built for the admin
     *
     * @return void
     */
    public function testAPausedTranslationCarriesTheLinkToWhereThePauseIsLifted(): void
    {
        $linked = new TextHelpFake(
            $this->presentTextHelp('')->presentation(TextHelpPlace::SetupTexts),
            new Availability(
                TextHelpAvailability::Paused,
                'The key was refused.',
                'Open usage',
                'texthelp/usage/index',
                ['tab' => 'keys']
            )
        );

        $availability = $this->textHelpSection($linked)->getData()['availability'] ?? null;

        self::assertIsArray($availability);
        self::assertSame(
            ['label' => 'Open usage', 'url' => 'https://admin.test/admin/texthelp/usage/index/tab=keys/key/9b8c7d/'],
            $availability['link'] ?? null
        );
    }
}
