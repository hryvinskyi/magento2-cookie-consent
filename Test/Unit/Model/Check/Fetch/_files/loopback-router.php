<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

/*
 * The router of the loopback storefront the fetcher's test talks to through PHP's built-in server: a page that sets
 * cookies and says what the request carried, a redirect, a body larger than the fetcher reads, and a slow answer.
 */
$uri = $_SERVER['REQUEST_URI'] ?? '/';
$path = parse_url(is_string($uri) ? $uri : '/', PHP_URL_PATH);
$path = is_string($path) ? $path : '/';
$routes = [
    '/page' => static function (): void {
        header('Set-Cookie: _srv_id=abc; Path=/; HttpOnly', false);
        header('Set-Cookie: _plain=xyz; Path=/', false);
        $query = $_SERVER['QUERY_STRING'] ?? null;
        file_put_contents(
            'php://output',
            '<html><head><script type="application/json" id="hryvinskyi-cookie-consent-config">{}</script></head>'
            . '<body>query=' . htmlspecialchars(is_string($query) ? $query : '')
            . ' cookie=' . (isset($_SERVER['HTTP_COOKIE']) ? 'sent' : 'none') . '</body></html>'
        );
    },
    '/redirect' => static function (): void {
        header('Location: /elsewhere?token=secret', true, 302);
    },
    '/elsewhere' => static function (): void {
        file_put_contents('php://output', 'followed');
    },
    '/big' => static function (): void {
        $chunk = str_repeat('a', 65536);
        for ($sent = 0; $sent < 48; $sent++) {
            file_put_contents('php://output', $chunk);
        }
    },
    '/slow' => static function (): void {
        sleep(4);
        file_put_contents('php://output', 'late');
    },
];
($routes[$path] ?? static function (): void {
    http_response_code(404);
})();
