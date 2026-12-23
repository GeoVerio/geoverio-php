<?php
declare(strict_types=1);

namespace GeoVerio;

use Closure;
use InvalidArgumentException;
use RuntimeException;

/** Synchronous, server-side GeoVerio API client. */
final class Client
{
    public const VERSION = '0.1.1';

    private readonly Closure $send;
    private readonly string $key;

    /** Optional transport receives (HTTPS URL, header list) and returns [status, body]. */
    public function __construct(#[\SensitiveParameter] string $key, ?Closure $transport = null)
    {
        if ($key === '' || preg_match('/[^\x21-\x7e]/', $key)) {
            throw new InvalidArgumentException('A valid server-side API key is required.');
        }
        $this->key = $key;
        $this->send = $transport ?? self::curl(...);
    }

    public function __debugInfo(): array
    {
        return ['version' => self::VERSION];
    }

    public function lookupIp(string $ip, array $fields = []): array
    {
        if (filter_var($ip, FILTER_VALIDATE_IP) === false) {
            throw new InvalidArgumentException('Expected an IPv4 or IPv6 address.');
        }
        return $this->get('https://ip.geoverio.com/v1/ip/' . rawurlencode($ip),
            $fields ? ['fields' => implode(',', $fields)] : []);
    }

    public function autocomplete(string $query, ?int $limit = null, ?string $state = null): array
    {
        if (strlen(trim($query)) < 2 || ($limit !== null && ($limit < 1 || $limit > 20))) {
            throw new InvalidArgumentException('Provide search text and a limit from 1 to 20.');
        }
        return $this->get('https://autocomplete.geoverio.com/v1/autocomplete',
            ['q' => trim($query), 'limit' => $limit, 'state' => $state]);
    }

    public function salesTax(string $address): array
    {
        if (strlen(trim($address)) < 3) {
            throw new InvalidArgumentException('Provide a US address or ZIP code.');
        }
        return $this->get('https://tax.geoverio.com/v1/tax', ['address' => trim($address)]);
    }

    public function quickPaycheck(float $gross, array $options = []): array
    {
        $names = ['frequency', 'state', 'filing_status', 'state_allowances', 'pay_date'];
        if (!is_finite($gross) || $gross <= 0 || array_diff(array_keys($options), $names)) {
            throw new InvalidArgumentException('Check the gross pay and payroll options.');
        }
        foreach ($options as $option) {
            if (!is_scalar($option)) {
                throw new InvalidArgumentException('Payroll options must be scalar.');
            }
        }
        return $this->get('https://payroll.geoverio.com/v1/paycheck/quick', ['gross' => $gross] + $options);
    }

    private function get(string $url, array $query): array
    {
        $params = http_build_query($query, '', '&', PHP_QUERY_RFC3986);
        $headers = ['Accept: application/json', 'Authorization: Bearer ' . $this->key];
        try {
            [$status, $body] = ($this->send)($url . ($params === '' ? '' : '?' . $params), $headers);
        } catch (\Throwable) {
            throw new RuntimeException('GeoVerio request failed.');
        }
        if ($status < 200 || $status >= 300) {
            throw new RuntimeException('GeoVerio HTTP error ' . (int) $status, (int) $status);
        }
        $data = json_decode($body, true, 512, JSON_BIGINT_AS_STRING);
        if (!is_array($data)) {
            throw new RuntimeException('Invalid response from GeoVerio.');
        }
        return $data;
    }

    private static function curl(string $url, #[\SensitiveParameter] array $headers): array
    {
        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_HTTPHEADER => $headers,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_CONNECTTIMEOUT => 4,
            CURLOPT_TIMEOUT => 12,
            CURLOPT_FOLLOWLOCATION => false,
            CURLOPT_PROTOCOLS => CURLPROTO_HTTPS,
            CURLOPT_USERAGENT => 'geoverio-php/' . self::VERSION,
        ]);
        $body = curl_exec($ch);
        if ($body === false) {
            throw new RuntimeException('Request failed.');
        }
        return [curl_getinfo($ch, CURLINFO_RESPONSE_CODE), $body];
    }
}
