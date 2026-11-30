<?php

namespace App\Http\Middleware;

use Illuminate\Http\Middleware\TrustProxies;
use Illuminate\Http\Request;
use InvalidArgumentException;

class TrustDeploymentProxy extends TrustProxies
{
    protected $headers = Request::HEADER_X_FORWARDED_PROTO;

    protected function setTrustedProxyIpAddresses(Request $request): void
    {
        $entries = array_filter(array_map(trim(...), explode(',', (string) config('security.trusted_proxy_cidrs'))));

        foreach ($entries as $entry) {
            [$ip, $prefix] = array_pad(explode('/', $entry, 2), 2, null);
            $isIpv6 = filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV6) !== false;
            $maxPrefix = $isIpv6 ? 128 : 32;

            if (! filter_var($ip, FILTER_VALIDATE_IP)
                || ($prefix !== null && (! ctype_digit($prefix) || (int) $prefix < 1 || (int) $prefix > $maxPrefix))) {
                throw new InvalidArgumentException('TRUSTED_PROXY_CIDRS solo admite IP o CIDR explícitos de proxy.');
            }
        }

        $this->setTrustedProxyIpAddressesToSpecificIps($request, $entries);
    }
}
