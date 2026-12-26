<?php

declare(strict_types=1);

namespace Valgorithms\Rigmesh\Web;

use Valgorithms\Rigmesh\Stream\Model\EncodedFrame;

/**
 * Binary WebSocket control message decoder, pointer-motion coalescer,
 * and video/audio frame packer shared by browser viewer bridges.
 */
final class ViewerControlCodec
{
    /**
     * @param list<array<string, mixed>> $messages
     * @return list<array<string, mixed>>
     */
    public static function coalesceControlMessages(array $messages): array
    {
        /** @var list<array<string, mixed>> $out */
        $out = [];
        foreach ($messages as $msg) {
            $type = (string) ($msg['type'] ?? '');
            $lastIdx = count($out) - 1;
            if ($lastIdx >= 0) {
                $prevType = (string) ($out[$lastIdx]['type'] ?? '');
                if ($type === 'mouse_abs' && $prevType === 'mouse_abs') {
                    $out[$lastIdx] = $msg;
                    continue;
                }
                if ($type === 'mouse_rel' && $prevType === 'mouse_rel') {
                    $out[$lastIdx] = [
                        'type' => 'mouse_rel',
                        'dx' => max(-2000, min(2000, (int) ($out[$lastIdx]['dx'] ?? 0) + (int) ($msg['dx'] ?? 0))),
                        'dy' => max(-2000, min(2000, (int) ($out[$lastIdx]['dy'] ?? 0) + (int) ($msg['dy'] ?? 0))),
                    ];
                    continue;
                }
            }
            $out[] = $msg;
        }

        return $out;
    }

    /**
     * @return array<string, mixed>|null
     */
    public static function decodeBinaryControlMessage(string $payload): ?array
    {
        $len = strlen($payload);
        if ($len < 3) {
            return null;
        }
        $type = ord($payload[0]);
        if ($type === 0x10 && $len === 5) {
            /** @var array{x: int, y: int} $u */
            $u = unpack('nx/ny', $payload, 1);

            return ['type' => 'mouse_abs', 'x' => $u['x'], 'y' => $u['y']];
        }
        if ($type === 0x11 && $len === 5) {
            /** @var array{dx: int, dy: int} $u */
            $u = unpack('ndx/ndy', $payload, 1);
            $dx = $u['dx'] >= 0x8000 ? $u['dx'] - 0x10000 : $u['dx'];
            $dy = $u['dy'] >= 0x8000 ? $u['dy'] - 0x10000 : $u['dy'];

            return ['type' => 'mouse_rel', 'dx' => $dx, 'dy' => $dy];
        }
        if ($type === 0x12 && $len === 3) {
            return ['type' => 'mouse_btn', 'code' => ord($payload[1]), 'pressed' => ord($payload[2]) !== 0];
        }
        if ($type === 0x13 && $len === 3) {
            $wx = ord($payload[1]);
            $wy = ord($payload[2]);

            return [
                'type' => 'mouse_wheel',
                'wx' => $wx >= 0x80 ? $wx - 0x100 : $wx,
                'wy' => $wy >= 0x80 ? $wy - 0x100 : $wy,
            ];
        }
        if ($type === 0x14 && $len === 3) {
            return ['type' => 'key', 'code' => ord($payload[1]), 'pressed' => ord($payload[2]) !== 0];
        }

        return null;
    }

    public static function packVideoMessage(EncodedFrame $frame, int $fallbackWidth, int $fallbackHeight): string
    {
        $w = $frame->width > 0 ? $frame->width : max(160, $fallbackWidth);
        $h = $frame->height > 0 ? $frame->height : max(120, $fallbackHeight);

        return chr(0x01)
            . chr($frame->isKeyframe ? 1 : 0)
            . pack('N', $w)
            . pack('N', $h)
            . pack('J', max(0, $frame->ptsUs))
            . $frame->payload;
    }

    public static function packAudioMessage(EncodedFrame $frame): string
    {
        return chr(0x02)
            . chr(0x00)
            . pack('NJ', max(0, $frame->frameId), max(0, $frame->ptsUs))
            . $frame->payload;
    }
}
