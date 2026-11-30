<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Unit\Model\Suggestion\Fake;

use Hryvinskyi\CookieConsent\Api\Data\AdviceInterfaceFactory;
use Hryvinskyi\CookieConsent\Api\Data\AdvisingReportInterfaceFactory;
use Hryvinskyi\CookieConsent\Api\Data\SuggestionInterfaceFactory;
use Hryvinskyi\CookieConsent\Model\Suggestion\PolicyFactsFactory;
use Hryvinskyi\CookieConsent\Model\Suggestion\SuggestionVerdictFactory;

/**
 * Takes the names of the suggestion values', verdicts' and facts' generated factories when the installation has
 * not generated them yet
 *
 * Magento writes a generated factory on demand; a unit run before that has no class to extend. Aliasing an empty
 * class to each generated name lets the recording factories extend them either way.
 */
class GeneratedSuggestionFactoryStandIn
{
    /**
     * Give each generated factory's name to an empty class unless the generated factory can be loaded
     *
     * Call it before a recording factory is first loaded.
     *
     * @return void
     */
    public static function standIn(): void
    {
        $generated = [
            SuggestionInterfaceFactory::class,
            AdviceInterfaceFactory::class,
            AdvisingReportInterfaceFactory::class,
            SuggestionVerdictFactory::class,
            PolicyFactsFactory::class,
        ];
        foreach ($generated as $class) {
            if (!class_exists($class)) {
                class_alias(GeneratedFactoryShell::class, $class);
            }
        }
    }
}
