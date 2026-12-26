<?php

declare(strict_types=1);

namespace Valgorithms\Rigmesh\Web;

/**
 * Loopback and private LAN host classifier covering IPv4, IPv6, ULA, link-local,
 * and IPv4-mapped IPv6 literals.
 */
final class HostClassifier
{
    public static function isLoopbackHost(string $host): bool
    {
        $h = strtolower(trim($host, " \t\n\r\0\x0B[]"));

        return $h === '127.0.0.1' || $h === 'localhost' || $h === '::1';
    }

    public static function isPrivateLanHost(string $host): bool
    {
        $h = strtolower(trim($host, " \t\n\r\0\x0B[]"));
        if ($h === '') {
            return false;
        }
        if ($h === 'localhost' || $h === '::1') {
            return true;
        }
        $packed = @inet_pton($h);
        if (!is_string($packed)) {
            return false;
        }
        if (strlen($packed) === 16) {
            if ($packed === str_repeat("\x00", 15) . "\x01") {
                return true;
            }
            $b0 = ord($packed[0]);
            $b1 = ord($packed[1]);
            if (($b0 & 0xFE) === 0xFC || ($b0 === 0xFE && ($b1 & 0xC0) === 0x80)) {
                return true;
            }
            if (substr($packed, 0, 12) === str_repeat("\x00", 10) . "\xff\xff") {
                $packed = substr($packed, 12, 4);
            } else {
                return false;
            }
        }
        if (strlen($packed) !== 4) {
            return false;
        }
        $o0 = ord($packed[0]);
        $o1 = ord($packed[1]);

        return $o0 === 127
            || $o0 === 10
            || ($o0 === 172 && $o1 >= 16 && $o1 <= 31)
            || ($o0 === 192 && $o1 === 168);
    }
}
