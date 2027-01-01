<?php

namespace DCarbone\PHPConsulAPITests\Unit\PHPLib;

use DCarbone\PHPConsulAPI\Config;
use DCarbone\PHPConsulAPI\PHPLib\Request;
use DCarbone\PHPConsulAPITests\ConsulEnvTrait;
use PHPUnit\Framework\TestCase;

final class RequestUriTest extends TestCase
{
    use ConsulEnvTrait;

    protected function setUp(): void
    {
        $this->isolateConsulEnv();
    }

    protected function tearDown(): void
    {
        $this->restoreConsulEnv();
    }

    private function uri(string $pathPrefix): string
    {
        $config = new Config(Address: '127.0.0.1:8500', Scheme: 'http', PathPrefix: $pathPrefix);
        $request = new Request(method: 'GET', path: 'v1/kv/foo', config: $config, body: null);
        $request->params->set('index', '5');
        return (string)$request->getUri();
    }

    public function testNoPathPrefix(): void
    {
        self::assertSame('http://127.0.0.1:8500/v1/kv/foo?index=5', $this->uri(''));
    }

    public function testPathPrefixWithLeadingSlash(): void
    {
        self::assertSame('http://127.0.0.1:8500/consul/v1/kv/foo?index=5', $this->uri('/consul'));
    }

    public function testPathPrefixWithoutLeadingSlashDoesNotAlterHost(): void
    {
        $uri = $this->uri('consul');
        self::assertSame('http://127.0.0.1:8500/consul/v1/kv/foo?index=5', $uri);
        self::assertSame('127.0.0.1', parse_url($uri, PHP_URL_HOST));
    }

    public function testPathPrefixQueryAndFragmentCharsStayInPath(): void
    {
        $uri = $this->uri('/p?x#y');
        self::assertSame('/p%3Fx%23y/v1/kv/foo', parse_url($uri, PHP_URL_PATH));
        self::assertSame('index=5', parse_url($uri, PHP_URL_QUERY));
        self::assertNull(parse_url($uri, PHP_URL_FRAGMENT));
    }
}
