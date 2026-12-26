<?php

declare(strict_types=1);

namespace Valgorithms\Rigmesh\Web;

use RuntimeException;

/**
 * RFC 6455 WebSocket frame encoder/decoder with bounded client frame sizes.
 */
final class WsFrameCodec
{
    public const string WS_GUID = '258EAFA5-E914-47DA-95CA-C5AB0DC85B11';
    public const int MAX_CLIENT_WS_FRAME_BYTES = 65_536;

    public static function computeAcceptKey(string $clientKey): string
    {
        return base64_encode(sha1(trim($clientKey) . self::WS_GUID, true));
    }

    public static function encodeFrame(string $payload, int $opcode = 0x1): string
    {
        $len = strlen($payload);
        $header = chr(0x80 | ($opcode & 0x0F));
        if ($len <= 125) {
            $header .= chr($len);
        } elseif ($len <= 65535) {
            $header .= chr(126) . pack('n', $len);
        } else {
            $header .= chr(127) . pack('J', $len);
        }

        return $header . $payload;
    }

    /**
     * Decode zero or more complete RFC 6455 frames from the front of $buffer, leaving partial bytes intact.
     *
     * @return list<array{opcode: int, payload: string}>
     */
    public static function decodeFrames(string &$buffer, int $maxFrameBytes = self::MAX_CLIENT_WS_FRAME_BYTES): array
    {
        $frames = [];
        while (true) {
            $bufLen = strlen($buffer);
            if ($bufLen < 2) {
                break;
            }
            $b0 = ord($buffer[0]);
            $b1 = ord($buffer[1]);
            $opcode = $b0 & 0x0F;
            $masked = ($b1 & 0x80) !== 0;
            $len = $b1 & 0x7F;
            $offset = 2;

            if ($len === 126) {
                if ($bufLen < 4) {
                    break;
                }
                /** @var array{len: int} $u */
                $u = unpack('nlen', substr($buffer, 2, 2));
                $len = (int) $u['len'];
                $offset = 4;
            } elseif ($len === 127) {
                if ($bufLen < 10) {
                    break;
                }
                /** @var array{len: int} $u */
                $u = unpack('Jlen', substr($buffer, 2, 8));
                $len = (int) $u['len'];
                $offset = 10;
            }

            if ($len < 0 || $len > $maxFrameBytes) {
                throw new RuntimeException('WebSocket client frame exceeds maximum allowed size.');
            }

            $maskKey = '';
            if ($masked) {
                if ($bufLen < $offset + 4) {
                    break;
                }
                $maskKey = substr($buffer, $offset, 4);
                $offset += 4;
            }
            if ($bufLen < $offset + $len) {
                break;
            }

            $payload = substr($buffer, $offset, $len);
            if ($masked && $len > 0) {
                $payload ^= substr(str_repeat($maskKey, (int) (($len + 3) / 4)), 0, $len);
            }

            $buffer = substr($buffer, $offset + $len);
            $frames[] = ['opcode' => $opcode, 'payload' => $payload];
        }

        return $frames;
    }
}
