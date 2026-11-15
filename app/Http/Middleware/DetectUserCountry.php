<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Cache;
use Stevebauman\Location\Facades\Location;

class DetectUserCountry
{
    public function handle(Request $request, Closure $next)
    {
        $clientIp = $this->resolveClientIp($request);

        if (
            ! session()->has('user_currency')
            || ! session()->has('visitor_geo_resolved')
            || session('detected_client_ip') !== $clientIp
        ) {
            [$country, $currency, $gateway, $region, $city] = $this->resolveGeoContext($clientIp);

            session([
                'detected_client_ip' => $clientIp,
                'user_currency'      => $currency,
                'user_country'       => $country,
                'payment_gateway'    => $gateway,
                'visitor_region'     => $region,
                'visitor_city'       => $city,
                'visitor_geo_resolved' => true,
            ]);
        }

        return $next($request);
    }

    private function resolveGeoContext(string $ip): array
    {
        // Cache by a hash of the IP; do not persist raw IP addresses in marketing analytics.
        // Lookup is approximate and may be unknown for VPNs, proxies or mobile networks.
        try {
            $position = Cache::remember(
                'mf_geo_' . hash('sha256', $ip),
                now()->addHours(12),
                fn () => Location::get($ip) ?: null
            );
            $country = $position && $position->countryCode
                ? strtoupper((string) $position->countryCode) : null;
            $region = $position && $position->regionName
                ? mb_substr(trim((string) $position->regionName), 0, 120) : null;
            $city = $position && $position->cityName
                ? mb_substr(trim((string) $position->cityName), 0, 120) : null;
        } catch (\Throwable) {
            $country = null;
            $region = null;
            $city = null;
        }

        $currency = $country === 'IN' ? 'INR' : 'USD';
        $gateway = $country === 'IN' ? 'ccavenue' : 'paypal';

        return [$country, $currency, $gateway, $region, $city];
    }

    private function resolveClientIp(Request $request): string
    {
        $candidates = [
            $request->headers->get('cf-connecting-ip'),
            $request->headers->get('x-real-ip'),
            $request->headers->get('x-forwarded-for'),
            $request->ip(),
        ];

        foreach ($candidates as $candidate) {
            if (! is_string($candidate) || trim($candidate) === '') {
                continue;
            }

            foreach (explode(',', $candidate) as $possibleIp) {
                $possibleIp = trim($possibleIp);

                if ($possibleIp === '' || ! filter_var($possibleIp, FILTER_VALIDATE_IP)) {
                    continue;
                }

                if ($this->isPublicIp($possibleIp)) {
                    return $possibleIp;
                }
            }
        }

        return '8.8.8.8';
    }

    private function isPublicIp(string $ip): bool
    {
        if (Str::startsWith($ip, ['127.', '10.', '192.168.'])) {
            return false;
        }

        if (preg_match('/^172\.(1[6-9]|2\d|3[0-1])\./', $ip)) {
            return false;
        }

        return (bool) filter_var(
            $ip,
            FILTER_VALIDATE_IP,
            FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE
        );
    }
}
