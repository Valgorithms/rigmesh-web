<?php

declare(strict_types=1);

namespace Valgorithms\Rigmesh\Web\Tests;

use PHPUnit\Framework\TestCase;
use Valgorithms\Rigmesh\Web\HostClassifier;
use Valgorithms\Rigmesh\Web\LoopbackAuthHelper;

final class HostClassifierAndAuthTest extends TestCase
{
    public function testClassifiesLoopbackAndPrivateLanHosts(): void
    {
        self::assertTrue(HostClassifier::isLoopbackHost('127.0.0.1'));
        self::assertTrue(HostClassifier::isLoopbackHost('localhost'));
        self::assertTrue(HostClassifier::isLoopbackHost('[::1]'));
        self::assertFalse(HostClassifier::isLoopbackHost('192.168.1.5'));

        self::assertTrue(HostClassifier::isPrivateLanHost('10.0.0.5'));
        self::assertTrue(HostClassifier::isPrivateLanHost('172.16.0.1'));
        self::assertFalse(HostClassifier::isPrivateLanHost('172.32.0.1'));
        self::assertTrue(HostClassifier::isPrivateLanHost('192.168.1.42'));
        self::assertTrue(HostClassifier::isPrivateLanHost('fd00::1234'));
        self::assertTrue(HostClassifier::isPrivateLanHost('[fe80::1]'));
        self::assertFalse(HostClassifier::isPrivateLanHost('203.0.113.5'));
        self::assertFalse(HostClassifier::isPrivateLanHost('example.com'));
    }

    public function testAuthTokenExtractionVerificationAndHttpResponse(): void
    {
        self::assertTrue(LoopbackAuthHelper::verifyToken('abc', 'abc'));
        self::assertFalse(LoopbackAuthHelper::verifyToken('abc', 'def'));
        self::assertFalse(LoopbackAuthHelper::verifyToken(null, 'abc'));

        self::assertSame('tok1', LoopbackAuthHelper::extractToken(['X-Rigmesh-Token' => 'tok1']));
        self::assertSame('tok2', LoopbackAuthHelper::extractToken(['Authorization' => 'Bearer tok2']));
        self::assertSame('tok3', LoopbackAuthHelper::extractToken([], 'a=1&token=tok3'));

        $resp = LoopbackAuthHelper::buildHttpResponse(200, 'OK', 'hello');
        self::assertStringContainsString('HTTP/1.1 200 OK', $resp);
        self::assertStringContainsString('Cache-Control: no-store', $resp);
        self::assertStringContainsString('X-Frame-Options: SAMEORIGIN', $resp);
        self::assertStringEndsWith("\r\n\r\nhello", $resp);
    }
}
