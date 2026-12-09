<?php

/**
 * This file is part of bigperson/exchange1c package.
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */
declare(strict_types=1);

namespace Bigperson\Exchange1C\Services;

use Bigperson\Exchange1C\Config;
use Bigperson\Exchange1C\Exceptions\Exchange1CException;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Session\Session;
use Symfony\Component\HttpFoundation\Session\SessionInterface;

/**
 * Class AuthService.
 */
class AuthService
{
    public const SESSION_KEY = 'cml_import';

    /**
     * @var Request
     */
    private $request;
    /**
     * @var Config
     */
    private $config;

    private SessionInterface $session;

    /**
     * AuthService constructor.
     *
     * @param Request $request
     * @param Config  $config
     */
    public function __construct(Request $request, Config $config)
    {
        $this->request = $request;
        $this->setSession();
        $this->config = $config;
    }

    /**
     * @return string
     */
    public function checkAuth()
    {
        if (
            $this->request->server->get('PHP_AUTH_USER') === $this->config->getLogin() &&
            $this->request->server->get('PHP_AUTH_PW') === $this->config->getPassword()
        ) {
            $this->session->set(self::SESSION_KEY.'_auth', $this->config->getLogin());
            $this->session->save();
            $response = "success\n";
            $response .= "laravel_session\n";
            $response .= $this->session->getId()."\n";
            $response .= 'timestamp='.time();
        } else {
            $response = "failure\n";
        }

        return $response;
    }

    /**
     * @throws Exchange1CException
     */
    public function auth(): void
    {
        // пользовательская настройка авторизации
        $configAuth = $this->config->getAuth();

        if ($configAuth['custom'] ?? false) {
            $method = $configAuth['callback'];
            if (!$method($this->config->getLogin(), $this->config->getPassword())) {
                throw new Exchange1CException('auth error');
            }
        } else {
            $login = $this->config->getLogin();
            $user = $this->session->get(self::SESSION_KEY.'_auth', null);

            if (!$user || $user != $login) {
                throw new Exchange1CException('auth error');
            }
        }
    }

    private function setSession(): void
    {
        if (!$this->request->hasSession()) {
            $session = new Session();
            $session->start();
            $this->request->setSession($session);
        }

        $this->session = $this->request->getSession();
    }
}
