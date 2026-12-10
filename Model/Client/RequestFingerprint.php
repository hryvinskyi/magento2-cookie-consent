<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Client;

use Hryvinskyi\ClientAddress\Api\ClientAddressInterface;
use Hryvinskyi\ClientAddress\Api\IpAnonymiserInterface;
use Hryvinskyi\CookieConsent\Model\Config\RecordSettingsInterface;
use Hryvinskyi\CookieConsent\Model\Request\CurrentStoreInterface;
use Hryvinskyi\RateLimit\Api\ClientAddressKeyInterface;
use Magento\Framework\App\RequestInterface;
use Magento\Framework\Encryption\EncryptorInterface;
use Magento\Framework\HTTP\PhpEnvironment\Request as HttpRequest;

/**
 * The fingerprint of the current request's caller, read from the store's client-address reader and the request
 *
 * This is the only class that reads the caller's address and user agent. The full address goes no further than
 * this method: what leaves is the anonymised address (or nothing, as the store's setting says) and a keyed hash of
 * the full address's client key for the throttle. An IPv4 address keys as itself and an IPv6 address as its /64
 * network, so a caller cannot take a new allowance by changing the low half of its address. The hash is keyed with
 * the installation's key, so a list of every IPv4 address hashed the same way cannot be built outside the
 * installation to reverse it.
 *
 * The address is the value of the one header the store names as set by its proxy, while that holds exactly one
 * address, else the address the platform resolves. The platform trusts a forwarding header by default and takes the
 * first address in it, so a store that names no header lets the caller choose the address this class sees. That is
 * why the address is only ever a throttle subject and an anonymised note, never an identity.
 *
 * A request that is not an HTTP request (the command line) has no user agent; one without an address has none.
 */
class RequestFingerprint implements ClientFingerprintInterface
{
    private const USER_AGENT = 'HTTP_USER_AGENT';

    /** Keeps the throttle subject apart from any other hash of the same address made with the same key */
    private const SUBJECT_CONTEXT = 'hryvinskyi_cookie_consent_client:';

    /**
     * @param RequestInterface $request
     * @param ClientAddressInterface $clientAddress
     * @param CurrentStoreInterface $currentStore
     * @param RecordSettingsInterface $settings
     * @param IpAnonymiserInterface $anonymiser
     * @param UserAgentText $userAgentText
     * @param EncryptorInterface $encryptor
     * @param ClientFingerprintFactory $fingerprints
     * @param ClientAddressKeyInterface $addressKeys
     */
    public function __construct(
        private readonly RequestInterface $request,
        private readonly ClientAddressInterface $clientAddress,
        private readonly CurrentStoreInterface $currentStore,
        private readonly RecordSettingsInterface $settings,
        private readonly IpAnonymiserInterface $anonymiser,
        private readonly UserAgentText $userAgentText,
        private readonly EncryptorInterface $encryptor,
        private readonly ClientFingerprintFactory $fingerprints,
        private readonly ClientAddressKeyInterface $addressKeys
    ) {
    }

    /**
     * @inheritDoc
     */
    public function current(): ClientFingerprint
    {
        $address = $this->clientAddress->current();
        $data = [
            'userAgent' => $this->userAgentText->clean($this->userAgent()),
            'throttleSubject' => $this->throttleSubject($address),
        ];
        $ip = $this->keptAddress($address);
        if ($ip !== null) {
            $data['ip'] = $ip;
        }

        return $this->fingerprints->create($data);
    }

    /**
     * The keyed hash of the address's client key; empty for no address
     *
     * @param string $address
     * @return string
     */
    private function throttleSubject(string $address): string
    {
        if ($address === '') {
            return '';
        }

        return $this->encryptor->hash(self::SUBJECT_CONTEXT . $this->addressKeys->of($address));
    }

    /**
     * What the store keeps of the address: its anonymised form, or nothing
     *
     * @param string $address
     * @return string|null
     */
    private function keptAddress(string $address): ?string
    {
        if ($address === ''
            || $this->settings->getAddressMode($this->currentStore->id()) !== AddressMode::Anonymised
        ) {
            return null;
        }

        return $this->anonymiser->anonymise($address);
    }

    /**
     * The user agent header as the caller sent it; empty when there is none
     *
     * @return string
     */
    private function userAgent(): string
    {
        if (!$this->request instanceof HttpRequest) {
            return '';
        }
        $value = $this->request->getServer(self::USER_AGENT);

        return is_string($value) ? $value : '';
    }
}
