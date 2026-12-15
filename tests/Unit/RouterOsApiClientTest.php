<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Services\MikrotikConfig;
use App\Services\RouterOsApiClient;
use App\Services\RouterOsProtocol;
use PHPUnit\Framework\TestCase;
use ReflectionProperty;

final class RouterOsApiClientTest extends TestCase
{
    public function testKickActiveTargetsUsernameAndRemovesSession(): void
    {
        $pair = stream_socket_pair(STREAM_PF_UNIX, STREAM_SOCK_STREAM, STREAM_IPPROTO_IP);
        self::assertIsArray($pair);

        [$clientSocket, $serverSocket] = $pair;

        $responses = RouterOsProtocol::encodeSentence(['!re', '=.id=*A', '=name=budi'])
            . RouterOsProtocol::encodeSentence(['!done'])
            . RouterOsProtocol::encodeSentence(['!done']);
        fwrite($serverSocket, $responses);

        $client = new RouterOsApiClient(new MikrotikConfig(
            'api',
            '127.0.0.1',
            8728,
            'admin',
            'secret',
            false,
            true,
            1,
        ));

        $socketProperty = new ReflectionProperty(RouterOsApiClient::class, 'socket');
        $socketProperty->setValue($client, $clientSocket);

        self::assertSame(1, $client->kickActive('pppoe', 'budi'));

        stream_set_blocking($serverSocket, false);
        $commands = stream_get_contents($serverSocket);
        self::assertIsString($commands);
        self::assertStringContainsString('?name=budi', $commands);
        self::assertStringContainsString('/ppp/active/remove', $commands);
        self::assertStringContainsString('=.id=*A', $commands);

        fclose($serverSocket);
    }
}
