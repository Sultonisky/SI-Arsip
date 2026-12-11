<?php

namespace App\Services;

use Illuminate\Http\Request;
use Illuminate\Support\Str;

class AuditRequestMetadata
{
    /**
     * @return array{
     *     request_id: ?string,
     *     ip_address: ?string,
     *     user_agent: ?string,
     *     browser: ?string,
     *     browser_version: ?string,
     *     platform: ?string,
     *     platform_version: ?string,
     *     device_type: ?string,
     *     referrer_host: ?string
     * }
     */
    public function fromRequest(Request $request): array
    {
        $userAgent = $request->userAgent();
        $userAgent = $userAgent === null || $userAgent === ''
            ? null
            : Str::limit($userAgent, 1000, '');
        [$browser, $browserVersion] = $this->detectBrowser($userAgent);
        [$platform, $platformVersion] = $this->detectPlatform($userAgent);
        $requestId = $request->attributes->get('audit_request_id');
        $referrerHost = parse_url($request->headers->get('referer', ''), PHP_URL_HOST);

        return [
            'request_id' => is_string($requestId) ? $requestId : null,
            'ip_address' => $request->ip(),
            'user_agent' => $userAgent,
            'browser' => $browser,
            'browser_version' => $browserVersion,
            'platform' => $platform,
            'platform_version' => $platformVersion,
            'device_type' => $this->detectDeviceType($userAgent),
            'referrer_host' => is_string($referrerHost) ? $referrerHost : null,
        ];
    }

    /**
     * @return array{0: ?string, 1: ?string}
     */
    private function detectBrowser(?string $userAgent): array
    {
        if ($userAgent === null) {
            return [null, null];
        }

        $patterns = [
            'Microsoft Edge' => '/(?:EdgA?|EdgiOS)\/([\d.]+)/i',
            'Opera' => '/(?:OPR|Opera)\/([\d.]+)/i',
            'Google Chrome' => '/(?:Chrome|CriOS)\/([\d.]+)/i',
            'Chromium' => '/Chromium\/([\d.]+)/i',
            'Mozilla Firefox' => '/(?:Firefox|FxiOS)\/([\d.]+)/i',
            'Internet Explorer' => '/(?:MSIE\s|rv:)([\d.]+)/i',
            'Safari' => '/Version\/([\d.]+).*Safari/i',
        ];

        foreach ($patterns as $browser => $pattern) {
            if (preg_match($pattern, $userAgent, $matches) === 1) {
                return [$browser, $matches[1]];
            }
        }

        return ['Other', null];
    }

    /**
     * @return array{0: ?string, 1: ?string}
     */
    private function detectPlatform(?string $userAgent): array
    {
        if ($userAgent === null) {
            return [null, null];
        }

        $patterns = [
            'Android' => '/Android\s+([\d.]+)/i',
            'iOS' => '/(?:iPhone|iPad|iPod).*?OS\s+([\d_]+)/i',
            'Windows' => '/Windows NT\s+([\d.]+)/i',
            'macOS' => '/Mac OS X\s+([\d_.]+)/i',
            'Chrome OS' => '/CrOS\s+\S+\s+([\d.]+)/i',
        ];

        foreach ($patterns as $platform => $pattern) {
            if (preg_match($pattern, $userAgent, $matches) === 1) {
                return [$platform, str_replace('_', '.', $matches[1])];
            }
        }

        return str_contains($userAgent, 'Linux') ? ['Linux', null] : ['Other', null];
    }

    private function detectDeviceType(?string $userAgent): ?string
    {
        if ($userAgent === null) {
            return null;
        }

        if (preg_match('/iPad|Tablet|PlayBook|Silk/i', $userAgent) === 1) {
            return 'Tablet';
        }

        if (preg_match('/Android/i', $userAgent) === 1) {
            return preg_match('/Mobile/i', $userAgent) === 1 ? 'Mobile' : 'Tablet';
        }

        if (preg_match('/iPhone|iPod|Mobile/i', $userAgent) === 1) {
            return 'Mobile';
        }

        return 'Desktop';
    }
}
