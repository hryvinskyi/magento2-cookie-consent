<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\ViewModel\Admin;

use Hryvinskyi\CookieConsent\Model\Admin\Page\KeyedAdminUrlInterface;
use Hryvinskyi\CookieConsent\Model\Admin\StoreViewsInterface;
use Magento\Framework\AuthorizationInterface;
use Magento\Framework\View\Element\Block\ArgumentInterface;
use Psr\Log\LoggerInterface;

/**
 * The header and the row of tabs every page of the consent admin prints above its island
 *
 * The tabs are the `items` array argument (adminhtml `di.xml`), keyed by a code, each an array of `label` (source
 * English, translated when shown), `route` (an admin route path `route/controller/action`, written with the route id),
 * `params` (named strings, optional), `resource` (the ACL resource the page needs), `sortOrder` (optional, 0 when left
 * out) and `count` (optional: a {@see NavigationCountInterface} whose number shows beside the label). A tab is shown
 * only to an admin the resource allows, in sort order, and the page whose code the header is given is the current
 * one. A declaration that breaks these rules fails the page, naming the tab. A count that fails is logged and left
 * out, so one broken counter never takes the navigation down.
 *
 * Nothing here is escaped: the template escapes everything it prints.
 *
 * @phpstan-type NavLink array{code: string, label: string, url: string, current: bool, count: int}
 * @phpstan-type NavDeclaration array{
 *     code: string,
 *     label: string,
 *     route: string,
 *     params: array<string, string>,
 *     resource: string,
 *     sortOrder: int,
 *     count: NavigationCountInterface|null
 * }
 */
class ModuleNavigation implements ArgumentInterface
{
    private const CODE = '/\A[a-z][a-z0-9_]{0,63}\z/';
    private const ROUTE = '/\A[A-Za-z0-9_]+\/[A-Za-z0-9_]+\/[A-Za-z0-9_]+\z/';

    /**
     * The checked declarations, sorted; read once
     *
     * @var list<NavDeclaration>|null
     */
    private ?array $declarations = null;

    /**
     * @param AuthorizationInterface $authorization
     * @param KeyedAdminUrlInterface $urlBuilder Builds each tab's address with its secret key
     * @param StoreViewsInterface $storeViews
     * @param LoggerInterface $logger
     * @param array<mixed> $items The tabs, keyed by code
     */
    public function __construct(
        private readonly AuthorizationInterface $authorization,
        private readonly KeyedAdminUrlInterface $urlBuilder,
        private readonly StoreViewsInterface $storeViews,
        private readonly LoggerInterface $logger,
        private readonly array $items = []
    ) {
    }

    /**
     * The tabs the signed-in admin may open, in sort order, the one of the given code marked current
     *
     * @param string $current The code of the page shown now
     * @return list<NavLink>
     * @throws \InvalidArgumentException When a tab is declared wrongly
     */
    public function getLinks(string $current): array
    {
        $links = [];
        foreach ($this->declarations() as $item) {
            if (!$this->authorization->isAllowed($item['resource'])) {
                continue;
            }
            $links[] = [
                'code' => $item['code'],
                'label' => (string) __($item['label']),
                'url' => $this->urlBuilder->getUrl($item['route'], $item['params']),
                'current' => $item['code'] === $current,
                'count' => $this->count($item),
            ];
        }

        return $links;
    }

    /**
     * The name of the page shown now: its tab's label, translated; empty when no tab has the code
     *
     * @param string $current
     * @return string
     * @throws \InvalidArgumentException When a tab is declared wrongly
     */
    public function getPageName(string $current): string
    {
        foreach ($this->declarations() as $item) {
            if ($item['code'] === $current) {
                return (string) __($item['label']);
            }
        }

        return '';
    }

    /**
     * The address *View storefront* opens: the default store view's home; empty when there is no store view
     *
     * @return string
     */
    public function getStorefrontUrl(): string
    {
        return $this->storeViews->defaultHome();
    }

    /**
     * A tab's count; 0 when it has none, or its counter failed
     *
     * @param NavDeclaration $item
     * @return int
     */
    private function count(array $item): int
    {
        if ($item['count'] === null) {
            return 0;
        }
        try {
            return max(0, $item['count']->count());
        } catch (\Throwable $failure) {
            $this->logger->error('The count of a consent admin tab failed and is left out.', [
                'tab' => $item['code'],
                'counter' => $item['count']::class,
                'exception' => $failure,
            ]);

            return 0;
        }
    }

    /**
     * The declarations, checked and sorted by sort order, then by code
     *
     * @return list<NavDeclaration>
     * @throws \InvalidArgumentException
     */
    private function declarations(): array
    {
        if ($this->declarations !== null) {
            return $this->declarations;
        }
        $declarations = [];
        foreach ($this->items as $code => $item) {
            $declarations[] = $this->declaration((string) $code, $item);
        }
        usort(
            $declarations,
            static fn (array $left, array $right): int => [$left['sortOrder'], $left['code']]
                <=> [$right['sortOrder'], $right['code']]
        );

        return $this->declarations = $declarations;
    }

    /**
     * One tab's declaration, checked
     *
     * @param string $code
     * @param mixed $item
     * @return NavDeclaration
     * @throws \InvalidArgumentException
     */
    private function declaration(string $code, mixed $item): array
    {
        if (preg_match(self::CODE, $code) !== 1 || !is_array($item)) {
            $this->fail($code, 'is keyed by a lower-case code and declared as an array');
        }
        $label = $item['label'] ?? null;
        $route = $item['route'] ?? null;
        $resource = $item['resource'] ?? null;
        $sortOrder = $item['sortOrder'] ?? 0;
        $count = $item['count'] ?? null;
        if (!is_string($label) || trim($label) === '') {
            $this->fail($code, 'has a label');
        }
        if (!is_string($route) || preg_match(self::ROUTE, $route) !== 1) {
            $this->fail($code, 'has a route path, route/controller/action');
        }
        if (!is_string($resource) || $resource === '') {
            $this->fail($code, 'names the ACL resource its page needs');
        }
        if (!is_numeric($sortOrder)) {
            $this->fail($code, 'has a numeric sort order');
        }
        if ($count !== null && !$count instanceof NavigationCountInterface) {
            $this->fail($code, 'counts through a NavigationCountInterface');
        }

        return [
            'code' => $code,
            'label' => $label,
            'route' => $route,
            'params' => $this->params($code, $item['params'] ?? []),
            'resource' => $resource,
            'sortOrder' => (int) $sortOrder,
            'count' => $count,
        ];
    }

    /**
     * A tab's route parameters, checked
     *
     * @param string $code
     * @param mixed $params
     * @return array<string, string>
     * @throws \InvalidArgumentException
     */
    private function params(string $code, mixed $params): array
    {
        if (!is_array($params)) {
            $this->fail($code, 'lists its route parameters as an array');
        }
        $checked = [];
        foreach ($params as $name => $value) {
            if (!is_string($name) || $name === '' || !is_string($value)) {
                $this->fail($code, 'has route parameters that are named strings');
            }
            $checked[$name] = $value;
        }

        return $checked;
    }

    /**
     * Refuse a tab declared wrongly
     *
     * @param string $code
     * @param string $rule What a tab must be, completing "A tab …"
     * @return never
     * @throws \InvalidArgumentException Always
     */
    private function fail(string $code, string $rule): never
    {
        throw new \InvalidArgumentException(sprintf(
            'The consent admin tab "%s" is declared wrongly: a tab %s.',
            $code,
            $rule
        ));
    }
}
