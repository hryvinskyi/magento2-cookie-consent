<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Runtime;

/**
 * The absolute addresses the storefront runtime talks to and loads
 */
interface RuntimeAddressesInterface
{
    /**
     * The store's endpoint addresses
     *
     * The REST addresses of the two endpoints, which carry the store code, and the declaration fragment's, which names
     * the store view with the store parameter when it shares its website's address.
     *
     * @param int $storeId
     * @return array{decisions: string, observations: string, declaration: string}
     * @throws \LogicException the store cannot be resolved
     */
    public function endpoints(int $storeId): array;

    /**
     * The addresses of the UI modules and of the stylesheet
     *
     * As the asset repository gives them for the current design: static-content version, theme, locale and the
     * minified name when the platform minifies.
     *
     * @return array{modules: array{banner: string, preferences: string, declaration: string, embed: string,
     *     trigger: string}, styles: string}
     * @throws \Magento\Framework\Exception\LocalizedException a file id cannot be resolved
     */
    public function ui(): array;

    /**
     * The address of the runtime file under the current design
     *
     * As the asset repository gives it — static-content version when files are signed, theme, locale and the
     * minified name when the platform minifies — followed by the static content version as `?v=`, so the address
     * changes with every deployment whether files are signed or not. The same address for every store of a design
     * and for every request, test requests included.
     *
     * @return string
     * @throws \Magento\Framework\Exception\LocalizedException the file id cannot be resolved
     */
    public function script(): string;
}
