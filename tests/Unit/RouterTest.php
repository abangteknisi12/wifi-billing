<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Http\HttpException;
use App\Http\Router;
use PHPUnit\Framework\TestCase;

final class RouterTest extends TestCase
{
    public function testDispatchRouteWithParameters(): void
    {
        $router = new Router();
        $router->get('/tagihan/{id}', static fn (string $id): string => 'invoice-' . $id);

        self::assertSame('invoice-42', $router->dispatch('GET', '/tagihan/42'));
    }

    public function testPathsAndParametersAreNormalized(): void
    {
        $router = new Router();
        $router->get('/pelanggan/{kode}/detail', static fn (string $kode): string => $kode);

        self::assertSame('WB-00001', $router->dispatch('GET', '/pelanggan/WB-00001/detail/'));
        self::assertSame('a/b', $router->dispatch('GET', '/pelanggan/a%2Fb/detail'));
    }

    public function testRootPathMatches(): void
    {
        $router = new Router();
        $router->get('/', static fn (): string => 'home');

        self::assertSame('home', $router->dispatch('GET', '/'));
        self::assertSame('home', $router->dispatch('GET', ''));
    }

    public function testHeadFallsBackToGetHandler(): void
    {
        $router = new Router();
        $router->get('/beranda', static fn (): string => 'ok');

        self::assertSame('ok', $router->dispatch('HEAD', '/beranda'));
    }

    public function testUnknownPathThrows404(): void
    {
        $router = new Router();
        $router->get('/beranda', static fn (): string => 'ok');

        $this->expectException(HttpException::class);
        $this->expectExceptionCode(0);

        try {
            $router->dispatch('GET', '/tidak-ada');
        } catch (HttpException $exception) {
            self::assertSame(404, $exception->statusCode);
            throw $exception;
        }
    }

    public function testWrongMethodThrows405WithAllowHeader(): void
    {
        $router = new Router();
        $router->get('/tagihan', static fn (): string => 'list');
        $router->post('/tagihan', static fn (): string => 'create');

        try {
            $router->dispatch('DELETE', '/tagihan');
            self::fail('HttpException 405 seharusnya dilempar.');
        } catch (HttpException $exception) {
            self::assertSame(405, $exception->statusCode);
            self::assertSame('GET, POST', $exception->headers['Allow']);
        }
    }
}
