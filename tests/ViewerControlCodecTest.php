<?php

declare(strict_types=1);

namespace Valgorithms\Rigmesh\Web\Tests;

use PHPUnit\Framework\TestCase;
use Valgorithms\Rigmesh\Stream\Model\EncodedFrame;
use Valgorithms\Rigmesh\Stream\Model\MediaTrack;
use Valgorithms\Rigmesh\Web\ViewerControlCodec;

final class ViewerControlCodecTest extends TestCase
{
    public function testDecodesBinaryControlsCoalescesAndPacksMedia(): void
    {
        $abs = ViewerControlCodec::decodeBinaryControlMessage(pack('Cnn', 0x10, 100, 200));
        $rel = ViewerControlCodec::decodeBinaryControlMessage(pack('Cnn', 0x11, 65531, 10));
        $btn = ViewerControlCodec::decodeBinaryControlMessage(pack('CCC', 0x12, 1, 1));
        $wheel = ViewerControlCodec::decodeBinaryControlMessage(pack('CCC', 0x13, 255, 2));
        $key = ViewerControlCodec::decodeBinaryControlMessage(pack('CCC', 0x14, 4, 1));

        self::assertSame(['type' => 'mouse_abs', 'x' => 100, 'y' => 200], $abs);
        self::assertSame(['type' => 'mouse_rel', 'dx' => -5, 'dy' => 10], $rel);
        self::assertSame(['type' => 'mouse_btn', 'code' => 1, 'pressed' => true], $btn);
        self::assertSame(['type' => 'mouse_wheel', 'wx' => -1, 'wy' => 2], $wheel);
        self::assertSame(['type' => 'key', 'code' => 4, 'pressed' => true], $key);
        self::assertNull(ViewerControlCodec::decodeBinaryControlMessage("\x99\x00\x00"));

        $coalesced = ViewerControlCodec::coalesceControlMessages([
            ['type' => 'mouse_abs', 'x' => 1, 'y' => 2],
            ['type' => 'mouse_abs', 'x' => 9, 'y' => 8],
            ['type' => 'mouse_rel', 'dx' => 10, 'dy' => -3],
            ['type' => 'mouse_rel', 'dx' => 5, 'dy' => 7],
            ['type' => 'mouse_btn', 'code' => 1, 'pressed' => true],
        ]);
        self::assertCount(3, $coalesced);
        self::assertSame(9, $coalesced[0]['x']);
        self::assertSame(15, $coalesced[1]['dx']);
        self::assertSame(4, $coalesced[1]['dy']);

        $vFrame = new EncodedFrame(MediaTrack::Video, 1, 1234, true, 'h264', 'h264-bytes', 1280, 720);
        $vPacked = ViewerControlCodec::packVideoMessage($vFrame, 640, 480);
        self::assertSame(0x01, ord($vPacked[0]));
        self::assertSame(1, ord($vPacked[1]));
        self::assertStringEndsWith('h264-bytes', $vPacked);

        $aFrame = new EncodedFrame(MediaTrack::Audio, 7, 5678, false, 'pcm', 'pcm');
        $aPacked = ViewerControlCodec::packAudioMessage($aFrame);
        self::assertSame(0x02, ord($aPacked[0]));
        self::assertStringEndsWith('pcm', $aPacked);
    }
}
