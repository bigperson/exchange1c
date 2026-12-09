<?php

/**
 * This file is part of bigperson/exchange1c package.
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */
declare(strict_types=1);

namespace Tests\Services;

use Bigperson\Exchange1C\Config;
use Bigperson\Exchange1C\Exceptions\Exchange1CException;
use Bigperson\Exchange1C\Services\AuthService;
use Illuminate\Contracts\Session\Session;
use Illuminate\Session\SymfonySessionDecorator;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Session\SessionInterface;
use Tests\TestCase;

class AuthServiceTest extends TestCase
{
    public function testCheckAuth(): void
    {
        $values = [
            'login'      => 'logintest',
            'password'   => 'passwordtest',
        ];
        $config = new Config($values);
        $request = new Request(server: [
            'PHP_AUTH_USER' => 'logintest',
            'PHP_AUTH_PW'   => 'passwordtest',
        ]);
        $session = $this->createMock(SessionInterface::class);
        $request->setSession($session);

        $authService = new AuthService($request, $config);
        $response = $authService->checkAuth();
        $this->assertTrue(strpos($response, 'success') === 0);
    }

    public function testCheckAuthIlluminate(): void
    {
        $values = [
            'login'      => 'logintest',
            'password'   => 'passwordtest',
        ];
        $config = new Config($values);
        $request = new Request(server: [
            'PHP_AUTH_USER' => 'logintest',
            'PHP_AUTH_PW'   => 'passwordtest',
        ]);
        $session = $this->createMock(Session::class);
        $session->method('getId')->willReturn('session-id');
        $session->expects($this->once())->method('put')->with(AuthService::SESSION_KEY.'_auth', 'logintest');
        $request->setSession(new SymfonySessionDecorator($session));

        $authService = new AuthService($request, $config);
        $response = $authService->checkAuth();
        $this->assertTrue(strpos($response, 'success') === 0);
    }

    public function testCheckAuthFail(): void
    {
        $values = [
            'login'      => 'logintest',
            'password'   => 'passwordtest',
        ];
        $config = new Config($values);
        $request = new Request(server: [
            'PHP_AUTH_USER' => 'logintest',
            'PHP_AUTH_PW'   => 'falledpassword',
        ]);
        $session = $this->createMock(SessionInterface::class);
        $request->setSession($session);

        $authService = new AuthService($request, $config);
        $response = $authService->checkAuth();
        $this->assertTrue(strpos($response, 'failure') === 0);
    }

    public function testAuth(): void
    {
        $values = [
            'login'      => 'logintest',
            'password'   => 'passwordtest',
        ];
        $config = new Config($values);
        $request = new Request();
        $session = $this->createMock(SessionInterface::class);
        $session->method('get')
            ->willReturn('logintest');
        $request->setSession($session);

        $authService = new AuthService($request, $config);
        $authService->auth();
        $this->assertTrue($request->hasSession());
    }

    public function testAuthException(): void
    {
        $this->expectException(Exchange1CException::class);
        $values = [
            'login'      => 'logintest',
            'password'   => 'passwordtest',
        ];
        $config = new Config($values);
        $request = new Request();
        $session = $this->createMock(SessionInterface::class);
        $session->method('get')
            ->willReturn(null);
        $request->setSession($session);

        $authService = new AuthService($request, $config);
        $authService->auth();
    }
}
