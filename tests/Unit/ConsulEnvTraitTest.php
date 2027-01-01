<?php

namespace DCarbone\PHPConsulAPITests\Unit;

use DCarbone\PHPConsulAPI\Consul;
use DCarbone\PHPConsulAPITests\ConsulEnvTrait;
use PHPUnit\Framework\TestCase;

final class ConsulEnvTraitTest extends TestCase
{
    use ConsulEnvTrait;

    public function testRestoresEachStoreIndependently(): void
    {
        $addr = Consul::HTTPAddrEnvName;
        $token = Consul::HTTPTokenEnvName;
        $auth = Consul::HTTPAuthEnvName;

        $orig = [];
        foreach ([$addr, $token, $auth] as $name) {
            $orig[$name] = [getenv($name), $_ENV[$name] ?? null, array_key_exists($name, $_ENV), $_SERVER[$name] ?? null, array_key_exists($name, $_SERVER)];
        }

        try {
            putenv("{$addr}=proc-addr");
            $_ENV[$addr] = 'env-addr';
            unset($_SERVER[$addr]);

            putenv($token);
            unset($_ENV[$token]);
            $_SERVER[$token] = 'server-token';

            putenv($auth);
            $_ENV[$auth] = 'env-auth';
            unset($_SERVER[$auth]);

            $this->isolateConsulEnv();
            self::assertFalse(getenv($addr));
            self::assertArrayNotHasKey($addr, $_ENV);
            self::assertArrayNotHasKey($token, $_SERVER);
            self::assertArrayNotHasKey($auth, $_ENV);

            $this->setEnv($addr, 'test-addr');
            $this->setEnv($token, 'test-token');
            $this->restoreConsulEnv();

            self::assertSame('proc-addr', getenv($addr));
            self::assertSame('env-addr', $_ENV[$addr]);
            self::assertArrayNotHasKey($addr, $_SERVER);

            self::assertFalse(getenv($token));
            self::assertArrayNotHasKey($token, $_ENV);
            self::assertSame('server-token', $_SERVER[$token]);

            self::assertFalse(getenv($auth));
            self::assertSame('env-auth', $_ENV[$auth]);
            self::assertArrayNotHasKey($auth, $_SERVER);
        } finally {
            $this->restoreConsulEnv();
            foreach ($orig as $name => [$proc, $env, $hasEnv, $server, $hasServer]) {
                false === $proc ? putenv($name) : putenv("{$name}={$proc}");
                if ($hasEnv) {
                    $_ENV[$name] = $env;
                } else {
                    unset($_ENV[$name]);
                }
                if ($hasServer) {
                    $_SERVER[$name] = $server;
                } else {
                    unset($_SERVER[$name]);
                }
            }
        }
    }
}
