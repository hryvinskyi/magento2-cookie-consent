<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Wizard;

/**
 * One section of the data the consent wizard's step plug-in reads
 *
 * An item of the `sections` argument of ConsentWizardData in the global di.xml, named after its key. The section is
 * read each time the wizard's page is built, during an admin request; a section that throws is logged and left out,
 * and the wizard opens without it.
 */
interface DataSectionInterface
{
    /**
     * The name the section is printed under, beside the others
     *
     * @return string up to 32 letters, digits and underscores, starting with a lower-case letter; never `v`
     */
    public function getKey(): string;

    /**
     * The section's data
     *
     * Plain JSON data, printed into the page as it is: never a secret. Anything that differs between scopes is keyed
     * by scope id (`default`, `website:<id>`, `store:<id>`).
     *
     * @return array<string, mixed>
     * @throws \Exception when the data cannot be read
     */
    public function getData(): array;
}
