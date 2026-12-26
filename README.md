# rigmesh-web

RFC 6455 WebSocket framing, loopback/LAN host classifier, binary viewer control/media codec, and loopback HTTP auth helpers extracted from `rigmesh` (PHP 8.6).

## Components

- **`WsFrameCodec`**: `WS_GUID`, `computeAcceptKey()`, `encodeFrame()`, and bounded `decodeFrames()`.
- **`HostClassifier`**: `isLoopbackHost()` and `isPrivateLanHost()` across IPv4/IPv6/ULA/link-local/IPv4-mapped addresses.
- **`ViewerControlCodec`**: `coalesceControlMessages()`, `decodeBinaryControlMessage()` (`0x10..0x14`), `packVideoMessage()`, and `packAudioMessage()`.
- **`LoopbackAuthHelper`**: constant-time `verifyToken()`, `extractToken()`, and hardened `buildHttpResponse()`.

## Verification

```bash
composer install --no-interaction
composer test
```

## License

MIT — see [LICENSE](LICENSE).
