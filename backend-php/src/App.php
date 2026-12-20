<?php

declare(strict_types=1);

namespace App;

use App\Controllers\AuthController;
use App\Controllers\FlowController;
use App\Controllers\HealthController;
use App\Controllers\PredictionController;
use App\Database\Connection;
use App\Http\HttpException;
use App\Http\Request;
use App\Http\Response;
use App\Http\Router;
use App\Repositories\FlowRepository;
use App\Repositories\ResultRepository;
use App\Repositories\TokenRepository;
use App\Repositories\UserRepository;
use App\Services\AuthService;
use App\Services\CurlMlClient;
use App\Services\MlClient;
use PDO;
use Throwable;

/** Wires dependencies and turns a Request into a Response (no globals, so it is fully testable). */
final class App
{
    private readonly Router $router;
    private readonly Logger $logger;
    public readonly PDO $pdo;

    public function __construct(
        private readonly Config $config,
        ?PDO $pdo = null,
        ?MlClient $ml = null,
        ?Clock $clock = null,
        ?Logger $logger = null,
    ) {
        $clock ??= new Clock();
        $this->logger = $logger ?? new Logger();
        $this->pdo = $pdo ?? Connection::open($config->dbPath);
        $ml ??= new CurlMlClient($config->mlServiceUrl, $config->mlTimeoutSeconds);

        $flows = new FlowRepository($this->pdo, $clock);
        $auth = new AuthService(new UserRepository($this->pdo, $clock), new TokenRepository($this->pdo), $clock, $config->tokenTtlHours);
        $health = new HealthController($this->pdo, $ml);
        $authController = new AuthController($auth, $config->maxBodyBytes);
        $flowController = new FlowController($flows, $auth);
        $predictions = new PredictionController($ml, new ResultRepository($this->pdo, $clock), $flows, $auth, $config->maxBodyBytes, $this->logger);

        $this->router = new Router();
        $this->router->add('GET', '/health', fn (Request $r): Response => $health->health());
        $this->router->add('POST', '/register', $authController->register(...));
        $this->router->add('POST', '/login', $authController->login(...));
        $this->router->add('POST', '/logout', $authController->logout(...));
        $this->router->add('GET', '/me', $authController->me(...));
        $this->router->add('GET', '/flows', $flowController->list(...));
        $this->router->add('GET', '/flows/{id}', $flowController->show(...));
        $this->router->add('POST', '/predict', $predictions->predict(...));
        $this->router->add('GET', '/results', $predictions->list(...));
        $this->router->add('GET', '/results/{id}', $predictions->show(...));
    }

    public function handle(Request $request): Response
    {
        if ($request->method === 'OPTIONS') {
            return $this->withCors(Response::noContent());
        }
        try {
            $response = $this->router->dispatch($request);
        } catch (HttpException $e) {
            $response = Response::error($e->status, $e->getMessage(), $e->details);
        } catch (Throwable $e) {
            $this->logger->info(sprintf('unhandled %s at %s:%d', $e::class, $e->getFile(), $e->getLine()));
            $response = Response::error(500, 'Internal server error', $this->config->isDevelopment() ? ['exception' => $e->getMessage()] : []);
        }

        return $this->withCors($response);
    }

    private function withCors(Response $response): Response
    {
        $response->headers += [
            'Access-Control-Allow-Origin' => $this->config->corsOrigin,
            'Access-Control-Allow-Methods' => 'GET, POST, OPTIONS',
            'Access-Control-Allow-Headers' => 'Authorization, Content-Type',
            'Access-Control-Max-Age' => '600',
            'Vary' => 'Origin',
            'X-Content-Type-Options' => 'nosniff',
            'X-Served-By' => 'php-api',
        ];

        return $response;
    }
}
