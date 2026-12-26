<?php

declare(strict_types=1);

namespace Valgorithms\Rigmesh\Web\Tests;

use PHPUnit\Framework\TestCase;
use RuntimeException;
use Valgorithms\Rigmesh\Web\WsFrameCodec;

final class WsFrameCodecTest extends TestCase
{
    public function testAcceptKeyAndRoundTripAndOversizeRejection(): void
    {
        self::assertSame(
            's3pPLMBiTxaQ9kYGzzhZRbK+xOo=',
            WsFrameCodec::computeAcceptKey('dGhlIHNhbXBsZSBub25jZQ=='),
        );

        $payload = str_repeat('A', 300);
        $wire = WsFrameCodec::encodeFrame($payload, 0x2);
        $partial = substr($wire, 0, 5);
        self::assertSame([], WsFrameCodec::decodeFrames($partial));
        $partial .= substr($wire, 5);
        $decoded = WsFrameCodec::decodeFrames($partial);
        self::assertCount(1, $decoded);
        self::assertSame(0x2, $decoded[0]['opcode']);
        self::assertSame($payload, $decoded[0]['payload']);
        self::assertSame('', $partial);

        // Masked client frame.
        $mask = "\x12\x34\x56\x78";
        $msg = 'hello';
        $maskedWire = chr(0x81) . chr(0x80 | strlen($msg)) . $mask . ($msg ^ substr(str_repeat($mask, 2), 0, strlen($msg)));
        $frames = WsFrameCodec::decodeFrames($maskedWire);
        self::assertSame('hello', $frames[0]['payload']);

        $tooBig = chr(0x82) . chr(126) . pack('n', 100);
        $this->expectException(RuntimeException::class);
        WsFrameCodec::decodeFrames($tooBig, 50);
    }
}
