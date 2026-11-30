<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Check\Fetch;

use Hryvinskyi\CookieConsent\Model\Check\AddressParts;
use Hryvinskyi\CookieConsent\Model\Check\CheckRefusedException;
use Hryvinskyi\CookieConsent\Model\Check\ReportReader;
use Hryvinskyi\CookieConsent\Model\Check\StorefrontFetcherInterface;
use Hryvinskyi\CookieConsent\Model\Check\StorefrontInterface;
use Hryvinskyi\CookieConsent\Model\Request\TestModeRequestInterface;
use Magento\Framework\HTTP\ClientFactory;
use Magento\Framework\HTTP\ClientInterface;

/**
 * Fetches with the platform's HTTP client, a new one per page
 *
 * The address is the origin of the store's secure base address, the page path and the test mode parameter, with the
 * store parameter when the store view shares its website's address; one
 * whose host is not the base address's is refused before any connection. The client is bounded: 5 seconds to
 * connect and 10 in all, HTTP and HTTPS only, the peer's certificate and host verified, no redirect followed, no
 * cookie sent. The body is read up to 2 MiB; the rest is not read, and what was read is inspected. From the answer
 * only the status, the place a redirect points to (as scheme, host and path) and the names of the cookies it sets,
 * each with whether it is `HttpOnly`, are kept with the body: a cookie's value is never read.
 *
 * @phpstan-import-type CheckFetch from StorefrontFetcherInterface
 * @phpstan-import-type CheckServerCookie from \Hryvinskyi\CookieConsent\Model\Check\CheckRun
 */
class HttpStorefrontFetcher implements StorefrontFetcherInterface
{
    /**
     * @param ClientFactory $clientFactory
     * @param StorefrontInterface $storefront
     * @param ReportReader $reader
     * @param AddressParts $addresses
     * @param int $connectTimeout seconds
     * @param int $timeout seconds, in all
     * @param int $maxBytes the most of the body read
     */
    public function __construct(
        private readonly ClientFactory $clientFactory,
        private readonly StorefrontInterface $storefront,
        private readonly ReportReader $reader,
        private readonly AddressParts $addresses,
        private readonly int $connectTimeout = 5,
        private readonly int $timeout = 10,
        private readonly int $maxBytes = 2097152
    ) {
    }

    /**
     * @inheritDoc
     */
    public function fetch(int $storeId, string $path): array
    {
        $address = $this->address($storeId, $path);
        if ($address === '') {
            return $this->failed(self::REFUSED);
        }
        $body = '';
        $full = false;
        $client = $this->clientFactory->create();
        $client->setTimeout($this->timeout);
        // One call: the client keeps only the options of its last setOptions().
        $client->setOptions([
            CURLOPT_CONNECTTIMEOUT => $this->connectTimeout,
            CURLOPT_PROTOCOLS => CURLPROTO_HTTP | CURLPROTO_HTTPS,
            CURLOPT_FOLLOWLOCATION => false,
            CURLOPT_SSL_VERIFYPEER => true,
            CURLOPT_SSL_VERIFYHOST => 2,
            CURLOPT_WRITEFUNCTION => function ($handle, string $chunk) use (&$body, &$full): int {
                $room = $this->maxBytes - strlen($body);
                $body .= substr($chunk, 0, max(0, $room));
                $full = strlen($chunk) > $room;

                // Fewer bytes than given ends the transfer: nothing past the limit is read.
                return $full ? 0 : strlen($chunk);
            },
        ]);
        try {
            $client->get($address);
        } catch (\Exception) {
            if (!$full || $client->getStatus() === 0) {
                return $this->failed(self::UNREACHABLE);
            }
        }

        return [
            'reached' => true,
            'reason' => '',
            'status' => $client->getStatus(),
            'redirect' => $this->redirect($client),
            'cookies' => $this->cookies($client),
            'body' => $body,
        ];
    }

    /**
     * The address of the page in test mode; empty when it is not a page of the store's origin
     *
     * @param int $storeId
     * @param string $path
     * @return string
     */
    private function address(int $storeId, string $path): string
    {
        if ($this->reader->path($path) !== $path) {
            return '';
        }
        try {
            $base = $this->addresses->split($this->storefront->secureBase($storeId));
        } catch (CheckRefusedException) {
            return '';
        }
        if ($base === null) {
            return '';
        }
        $origin = $base['scheme'] . '://' . $base['host'] . ($base['port'] !== '' ? ':' . $base['port'] : '');
        $address = $this->storefront->reach(
            $storeId,
            $origin . $path . '?' . TestModeRequestInterface::PARAM . '=' . TestModeRequestInterface::ENTER
        );

        return $this->addresses->host($address) === $base['host'] ? $address : '';
    }

    /**
     * Where the answer redirects to, as scheme, host and path, or the path alone; empty when it does not redirect
     *
     * @param ClientInterface $client
     * @return string
     */
    private function redirect(ClientInterface $client): string
    {
        $status = $client->getStatus();
        if ($status < 300 || $status >= 400) {
            return '';
        }
        foreach ($this->headers($client) as $name => $value) {
            if (strtolower((string) $name) === 'location' && is_string($value)) {
                return $this->reader->address($value) ?: $this->reader->path($value);
            }
        }

        return '';
    }

    /**
     * The cookies the answer sets, by name, with whether each is `HttpOnly`
     *
     * @param ClientInterface $client
     * @return list<CheckServerCookie>
     */
    private function cookies(ClientInterface $client): array
    {
        $lines = $this->headers($client)['Set-Cookie'] ?? [];
        $cookies = [];
        foreach (is_array($lines) ? $lines : [] as $line) {
            if (!is_string($line) || !str_contains($line, '=')) {
                continue;
            }
            $name = trim(substr($line, 0, (int) strpos($line, '=')));
            if ($name === '') {
                continue;
            }
            $cookies[$name] = [
                'name' => $name,
                'http_only' => preg_match('/;\s*httponly\s*(;|$)/i', $line) === 1,
            ];
        }

        return array_values($cookies);
    }

    /**
     * The answer's headers as the client keeps them
     *
     * @param ClientInterface $client
     * @return array<array-key, mixed>
     */
    private function headers(ClientInterface $client): array
    {
        return $client->getHeaders();
    }

    /**
     * A page that could not be fetched
     *
     * @param string $reason
     * @return CheckFetch
     */
    private function failed(string $reason): array
    {
        return [
            'reached' => false,
            'reason' => $reason,
            'status' => 0,
            'redirect' => '',
            'cookies' => [],
            'body' => '',
        ];
    }
}
