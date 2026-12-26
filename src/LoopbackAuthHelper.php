<?php

declare(strict_types=1);

namespace Valgorithms\Rigmesh\Web;

/**
 * Constant-time loopback session token verification and hardened HTTP response builder.
 */
final class LoopbackAuthHelper
{
    public static function verifyToken(?string $supplied, string $expected): bool
    {
        if ($supplied === null || $supplied === '' || $expected === '') {
            return false;
        }

        return hash_equals($expected, $supplied);
    }

    /**
     * Extract a session token from lowercase-normalized headers (`x-rigmesh-token`,
     * `authorization: Bearer ...`) or an optional query string (`?token=...`).
     *
     * @param array<string, string> $headers
     */
    public static function extractToken(array $headers, ?string $queryString = null): ?string
    {
        $lower = array_change_key_case($headers, CASE_LOWER);
        if (isset($lower['x-rigmesh-token']) && trim($lower['x-rigmesh-token']) !== '') {
            return trim($lower['x-rigmesh-token']);
        }
        if (isset($lower['authorization']) && preg_match('/^Bearer\s+(\S+)$/i', trim($lower['authorization']), $m) === 1) {
            return $m[1];
        }
        if ($queryString !== null && $queryString !== '') {
            $query = [];
            parse_str($queryString, $query);
            if (isset($query['token']) && is_string($query['token']) && trim($query['token']) !== '') {
                return trim($query['token']);
            }
        }

        return null;
    }

    /**
     * @param array<string, string> $extraHeaders
     */
    public static function buildHttpResponse(
        int $status,
        string $reason,
        string $body,
        string $contentType = 'text/plain; charset=utf-8',
        array $extraHeaders = [],
    ): string {
        $headers = array_merge([
            'Content-Type' => $contentType,
            'Content-Length' => (string) strlen($body),
            'Cache-Control' => 'no-store',
            'X-Content-Type-Options' => 'nosniff',
            'X-Frame-Options' => 'SAMEORIGIN',
            'Connection' => 'close',
        ], $extraHeaders);

        $lines = ["HTTP/1.1 {$status} {$reason}"];
        foreach ($headers as $name => $value) {
            $lines[] = "{$name}: {$value}";
        }

        return implode("\r\n", $lines) . "\r\n\r\n" . $body;
    }
}
