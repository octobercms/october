<?php namespace System\Classes\ResizeImages;

use October\Rain\Filesystem\Definitions as FileDefinitions;
use finfo;

/**
 * ValidatesExternalImages guards the external image fetcher against SSRF and
 * non-image sources; kept separate from the resizer's core logic
 *
 * @package october\system
 * @author Alexey Bobkov, Samuel Georges
 */
trait ValidatesExternalImages
{
    /**
     * validateExternalImageUrl checks if an external URL has a valid image extension
     */
    protected function validateExternalImageUrl(string $url): bool
    {
        $path = parse_url($url, PHP_URL_PATH);
        if (!$path) {
            return false;
        }

        $extension = strtolower(pathinfo($path, PATHINFO_EXTENSION));
        if (!$extension) {
            return false;
        }

        return in_array($extension, FileDefinitions::get('image_extensions'));
    }

    /**
     * validateExternalImageHost rejects URLs whose scheme is not http(s) or whose
     * host resolves to a loopback, private, link-local, or reserved address
     */
    protected function validateExternalImageHost(string $url): bool
    {
        return (bool) $this->resolveExternalImageHost($url);
    }

    /**
     * resolveExternalImageHost returns the validated addresses the URL may be fetched
     * from, one per IP family with IPv4 first, or none when the URL is rejected
     */
    protected function resolveExternalImageHost(string $url): array
    {
        $parts = parse_url($url);
        if (!$parts || !isset($parts['scheme'], $parts['host'])) {
            return [];
        }

        if (!in_array(strtolower($parts['scheme']), ['http', 'https'], true)) {
            return [];
        }

        // parse_url returns IPv6 literals wrapped in brackets, e.g. [::1]
        $host = trim($parts['host'], '[]');

        if (!$this->isCanonicalHost($host)) {
            return [];
        }

        $ips = filter_var($host, FILTER_VALIDATE_IP) ? [$host] : $this->lookupExternalImageHost($host);
        if (empty($ips)) {
            return [];
        }

        foreach ($ips as $ip) {
            // Unwrap IPv4-mapped IPv6 so FILTER_FLAG_NO_PRIV_RANGE/NO_RES_RANGE apply to the embedded IPv4
            $normalized = $this->normalizeIpForRangeCheck($ip);
            if ($normalized === null) {
                return [];
            }

            if (!filter_var($normalized, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE)) {
                return [];
            }
        }

        $ipv4 = array_filter($ips, fn($ip) => (bool) filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4));
        $ipv6 = array_diff($ips, $ipv4);

        return array_merge(array_slice($ipv4, 0, 1), array_slice($ipv6, 0, 1));
    }

    /**
     * lookupExternalImageHost returns the A and AAAA addresses for a host name
     */
    protected function lookupExternalImageHost(string $host): array
    {
        $ips = [];

        $records = @dns_get_record($host, DNS_A | DNS_AAAA);
        if (is_array($records)) {
            foreach ($records as $record) {
                $ips[] = $record['ip'] ?? $record['ipv6'] ?? null;
            }
        }

        return array_values(array_filter($ips));
    }

    /**
     * fetchExternalImage downloads the URL from its validated addresses, so the
     * host name is never resolved a second time
     */
    protected function fetchExternalImage(string $url, array $addresses): string
    {
        foreach ($addresses as $address) {
            [$requestUrl, $options] = $this->makeExternalImageRequest($url, $address);

            $contents = @file_get_contents($requestUrl, false, stream_context_create($options));
            if ($contents !== false) {
                return $contents;
            }
        }

        return '';
    }

    /**
     * makeExternalImageRequest returns the URL and stream options that connect to the
     * given address while sending the original host name
     */
    protected function makeExternalImageRequest(string $url, string $address): array
    {
        $options = ['http' => ['timeout' => 5, 'follow_location' => 0]];

        $parts = parse_url($url);
        $host = $parts['host'];
        if (filter_var(trim($host, '[]'), FILTER_VALIDATE_IP)) {
            return [$url, $options];
        }

        $auth = isset($parts['user']) ? $parts['user'] . (isset($parts['pass']) ? ':' . $parts['pass'] : '') . '@' : '';
        $port = isset($parts['port']) ? ':' . $parts['port'] : '';
        $query = isset($parts['query']) ? '?' . $parts['query'] : '';
        $address = str_contains($address, ':') ? '[' . $address . ']' : $address;

        $options['http']['header'] = 'Host: ' . $host . $port;
        $options['ssl']['peer_name'] = $host;

        return [$parts['scheme'] . '://' . $auth . $address . $port . ($parts['path'] ?? '/') . $query, $options];
    }

    /**
     * validateImageContents checks the fetched bytes are actually an image by MIME type
     */
    protected function validateImageContents(string $contents): bool
    {
        if (empty($contents)) {
            return false;
        }

        $mimeType = (new finfo(FILEINFO_MIME_TYPE))->buffer($contents);
        if (!$mimeType) {
            return false;
        }

        return str_starts_with($mimeType, 'image/');
    }

    /**
     * isCanonicalHost rejects non-canonical numeric IPv4 spellings (leading-zero/octal,
     * hex, abbreviated, integer) that dns_get_record and libc getaddrinfo parse differently
     */
    protected function isCanonicalHost(string $host): bool
    {
        if (filter_var($host, FILTER_VALIDATE_IP)) {
            return true;
        }

        if (preg_match('/^[0-9a-fA-Fx.]+$/', $host)) {
            return false;
        }

        return true;
    }

    /**
     * normalizeIpForRangeCheck converts IPv4-mapped and IPv4-compatible IPv6
     * addresses to their embedded IPv4 form so private-range checks apply
     */
    protected function normalizeIpForRangeCheck(string $ip): ?string
    {
        $packed = @inet_pton($ip);
        if ($packed === false) {
            return null;
        }

        if (strlen($packed) === 16) {
            // IPv4-mapped IPv6: ::ffff:a.b.c.d
            if (strncmp($packed, str_repeat("\0", 10) . "\xff\xff", 12) === 0) {
                return inet_ntop(substr($packed, 12));
            }

            // IPv4-compatible IPv6: ::a.b.c.d, but preserve :: and ::1 for the range filter
            $tail = substr($packed, 12);
            if (strncmp($packed, str_repeat("\0", 12), 12) === 0 && $tail !== "\0\0\0\0" && $tail !== "\0\0\0\1") {
                return inet_ntop($tail);
            }
        }

        return $ip;
    }
}
