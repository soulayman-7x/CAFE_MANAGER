<?php

declare(strict_types=1);

namespace Core;

use App\Middleware\AuthMiddleware;
use App\Middleware\CsrfMiddleware;
use App\Middleware\GuestMiddleware;
use Core\Exceptions\AuthorizationException;
use Core\Exceptions\CsrfException;
use Core\Exceptions\HttpException;
use Core\Exceptions\ValidationException;
use DateTimeZone;
use ReflectionClass;
use ReflectionNamedType;
use RuntimeException;
use Throwable;

/**
 * Application bootstrapper, lightweight DI container, middleware pipeline, and global error handler.
 */
final class Application
{
    private static ?self $instance = null;

    /** @var array<string, mixed> */
    private array $config = [];

    /** @var array<class-string, object> */
    private array $instances = [];

    /** @var array<string, callable(self): object> */
    private array $factories = [];

    /** @var array<string, class-string> */
    private array $middlewareAliases = [
        'auth' => AuthMiddleware::class,
        'guest' => GuestMiddleware::class,
        'csrf' => CsrfMiddleware::class,
    ];

    private string $currentBasePath = '';
    private string $currentPath = '/';

    public function __construct(
        private readonly string $basePath,
    ) {
        self::$instance = $this;
        $this->boot();
    }

    public static function getInstance(): self
    {
        if (self::$instance === null) {
            throw new RuntimeException('Application has not been booted.');
        }

        return self::$instance;
    }

    public function basePath(string $sub = ''): string
    {
        $root = rtrim($this->basePath, '/\\');
        return $sub === '' ? $root : $root . DIRECTORY_SEPARATOR . ltrim(str_replace(['/', '\\'], DIRECTORY_SEPARATOR, $sub), DIRECTORY_SEPARATOR);
    }

    /**
     * @return array<string, mixed>
     */
    public function config(string $section): array
    {
        return $this->config[$section] ?? [];
    }

    public function setCurrentBasePath(string $basePath): void
    {
        $this->currentBasePath = rtrim($basePath, '/');
    }

    public function currentBasePath(): string
    {
        return $this->currentBasePath;
    }

    public function currentPath(): string
    {
        return $this->currentPath;
    }

    public function registerInstance(string $id, object $instance): void
    {
        $this->instances[$id] = $instance;
    }

    /**
     * @param callable(self): object $factory
     */
    public function registerFactory(string $id, callable $factory): void
    {
        $this->factories[$id] = $factory;
    }

    public function make(string $class): object
    {
        if (isset($this->instances[$class])) {
            return $this->instances[$class];
        }

        if (isset($this->factories[$class])) {
            $obj = ($this->factories[$class])($this);
            $this->instances[$class] = $obj;
            return $obj;
        }

        if (!class_exists($class)) {
            throw new RuntimeException("Class {$class} does not exist.");
        }

        $ref = new ReflectionClass($class);
        $constructor = $ref->getConstructor();
        if ($constructor === null || $constructor->getNumberOfParameters() === 0) {
            return $ref->newInstance();
        }

        $args = [];
        foreach ($constructor->getParameters() as $param) {
            $type = $param->getType();
            if ($type instanceof ReflectionNamedType && !$type->isBuiltin()) {
                $args[] = $this->make($type->getName());
                continue;
            }
            if ($param->isDefaultValueAvailable()) {
                $args[] = $param->getDefaultValue();
                continue;
            }
            throw new RuntimeException("Cannot resolve parameter \${$param->getName()} for {$class}.");
        }

        return $ref->newInstanceArgs($args);
    }

    public function router(): Router
    {
        /** @var Router */
        return $this->make(Router::class);
    }

    public function session(): Session
    {
        /** @var Session */
        return $this->make(Session::class);
    }

    public function auth(): Auth
    {
        /** @var Auth */
        return $this->make(Auth::class);
    }

    public function translator(): Translator
    {
        /** @var Translator */
        return $this->make(Translator::class);
    }

    public function database(): Database
    {
        /** @var Database */
        return $this->make(Database::class);
    }

    public function loadRoutes(): void
    {
        $router = $this->router();
        $webRoutes = $this->basePath('routes/web.php');
        $apiRoutes = $this->basePath('routes/api.php');

        if (is_file($webRoutes)) {
            require $webRoutes;
        }
        if (is_file($apiRoutes)) {
            require $apiRoutes;
        }
    }

    public function handle(Request $request): Response
    {
        $this->setCurrentBasePath($request->basePath());
        $this->currentPath = $request->path();

        $session = $this->session();
        $session->start();
        $session->ageFlashData();

        $translator = $this->translator();
        $locale = $session->get('locale');
        if (is_string($locale)) {
            $translator->setLocale($locale);
        }

        try {
            $resolved = $this->router()->resolve($request->method(), $request->path());
            $route = $resolved['route'];
            $request->setRouteParams($resolved['params']);

            $pipeline = $this->buildPipeline($route, function (Request $req) use ($route): Response {
                if ($route->permission() !== null) {
                    $this->auth()->authorize($route->permission());
                }

                return $this->invokeHandler($route->handler(), $req);
            });

            return $pipeline($request);
        } catch (Throwable $e) {
            return $this->handleException($e, $request);
        }
    }

    public function run(): void
    {
        $this->loadRoutes();
        $request = Request::capture();
        $response = $this->handle($request);
        $response->send();
    }

    private function boot(): void
    {
        date_default_timezone_set('UTC');

        $env = getenv('APP_ENV') ?: ($_ENV['APP_ENV'] ?? null);
        if ($env === 'testing' && is_file($this->basePath('.env.testing'))) {
            Env::load($this->basePath('.env.testing'), true);
        } else {
            Env::load($this->basePath('.env'));
        }

        $this->config['app'] = require $this->basePath('config/app.php');
        $this->config['database'] = require $this->basePath('config/database.php');
        $this->config['security'] = require $this->basePath('config/security.php');
        $this->config['permissions'] = require $this->basePath('config/permissions.php');

        // Validate configured presentation timezone early
        new DateTimeZone((string) ($this->config['app']['timezone'] ?? 'Africa/Casablanca'));

        Response::configure(
            $this->basePath('app/Views'),
            (array) ($this->config['security']['headers'] ?? [])
        );

        $router = new Router();
        $database = new Database($this->config['database']);
        Database::setInstance($database);

        $session = new Session((array) ($this->config['security']['session'] ?? []));
        $auth = new Auth($session);
        $auth->setUserResolver(function (int $userId): ?array {
            /** @var \App\Repositories\UserRepository $repo */
            $repo = $this->make(\App\Repositories\UserRepository::class);
            return $repo->findAuthProfileById($userId);
        });
        $translator = new Translator(
            $this->basePath('lang'),
            (string) ($this->config['app']['default_locale'] ?? 'ar'),
            (array) ($this->config['app']['supported_locales'] ?? ['ar', 'fr'])
        );

        Validator::setTranslator(static fn (string $key, array $replace): string => $translator->get($key, $replace));

        $this->registerInstance(self::class, $this);
        $this->registerInstance(Router::class, $router);
        $this->registerInstance(Database::class, $database);
        $this->registerInstance(Session::class, $session);
        $this->registerInstance(Auth::class, $auth);
        $this->registerInstance(Translator::class, $translator);

        $helpers = $this->basePath('app/Helpers/functions.php');
        if (is_file($helpers)) {
            require_once $helpers;
        }

        if (PHP_SAPI !== 'cli') {
            $this->registerErrorHandlers();
        }
    }

    private function registerErrorHandlers(): void
    {
        ini_set('display_errors', '0');

        set_error_handler(function (int $severity, string $message, string $file, int $line): bool {
            if (!(error_reporting() & $severity)) {
                return false;
            }
            $this->logMessage('warning', sprintf('PHP error [%d]: %s in %s:%d', $severity, $message, basename($file), $line));
            return true;
        });
    }

    /**
     * @param callable(Request): Response $destination
     * @return callable(Request): Response
     */
    private function buildPipeline(RouteDefinition $route, callable $destination): callable
    {
        $next = $destination;
        $middlewares = array_reverse($route->middlewares());

        foreach ($middlewares as $mw) {
            $class = $this->middlewareAliases[$mw] ?? $mw;
            $middlewareObj = $this->make($class);
            $prevNext = $next;
            $next = static fn (Request $req): Response => $middlewareObj->handle($req, $prevNext);
        }

        return $next;
    }

    /**
     * @param callable|array{0: class-string, 1: string} $handler
     */
    private function invokeHandler(mixed $handler, Request $request): Response
    {
        if (is_callable($handler)) {
            $result = $handler($request);
            return $result instanceof Response ? $result : Response::html((string) $result);
        }

        if (is_array($handler) && count($handler) === 2) {
            [$class, $method] = $handler;
            $controller = $this->make($class);
            $result = $controller->$method($request);
            return $result instanceof Response ? $result : Response::html((string) $result);
        }

        throw new RuntimeException('Invalid route handler.');
    }

    private function handleException(Throwable $e, Request $request): Response
    {
        $translator = $this->translator();

        if ($e instanceof ValidationException) {
            if ($request->expectsJson()) {
                return Response::json(false, null, [
                    'code' => 'validation_error',
                    'message' => $translator->get('common.validation_failed'),
                    'fields' => $e->errors,
                ], 422);
            }

            $this->session()->flash('errors', $e->errors);
            $old = $request->post();
            unset($old['password'], $old['password_confirmation'], $old['_csrf_token']);
            $this->session()->flash('old', $old);

            $referer = $request->header('referer') ?: $this->url('/login');
            return Response::redirect($referer, 302);
        }

        if ($e instanceof AuthorizationException) {
            if ($request->expectsJson()) {
                return Response::json(false, null, [
                    'code' => 'forbidden',
                    'message' => $translator->get('common.forbidden'),
                ], 403);
            }
            return $this->renderErrorPage(403, $translator->get('common.forbidden'));
        }

        if ($e instanceof CsrfException) {
            if ($request->expectsJson()) {
                return Response::json(false, null, [
                    'code' => 'csrf_mismatch',
                    'message' => $translator->get('common.csrf_expired'),
                ], 419);
            }
            return $this->renderErrorPage(419, $translator->get('common.csrf_expired'));
        }

        if ($e instanceof HttpException) {
            $msg = match ($e->statusCode) {
                404 => $translator->get('common.not_found'),
                405 => $translator->get('common.method_not_allowed'),
                default => $translator->get('common.error_generic'),
            };

            if ($request->expectsJson()) {
                return Response::json(false, null, [
                    'code' => $e->errorCode,
                    'message' => $msg,
                ], $e->statusCode, $e->headers);
            }

            return $this->renderErrorPage($e->statusCode, $msg, null, $e->headers);
        }

        $refId = 'ERR-' . strtoupper(bin2hex(random_bytes(4)));
        $this->logMessage('error', sprintf(
            '[%s] %s: %s in %s:%d',
            $refId,
            $e::class,
            $e->getMessage(),
            basename($e->getFile()),
            $e->getLine()
        ));

        $genericMsg = $translator->get('common.server_error');
        if ($request->expectsJson()) {
            return Response::json(false, null, [
                'code' => 'server_error',
                'message' => $genericMsg . ' (' . $refId . ')',
                'reference' => $refId,
            ], 500);
        }

        return $this->renderErrorPage(500, $genericMsg, $refId);
    }

    /**
     * @param array<string, string> $headers
     */
    private function renderErrorPage(int $status, string $message, ?string $refId = null, array $headers = []): Response
    {
        $errorView = $this->basePath('app/Views/errors/http.php');
        if (is_file($errorView)) {
            $resp = Response::view('errors/http', [
                'status' => $status,
                'message' => $message,
                'refId' => $refId,
                'title' => (string) $status,
            ], $status, 'auth');

            foreach ($headers as $k => $v) {
                $resp = $resp->withHeader($k, $v);
            }
            return $resp;
        }

        $escaped = htmlspecialchars($message, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
        $refLine = $refId !== null ? '<p>Ref: ' . htmlspecialchars($refId, ENT_QUOTES, 'UTF-8') . '</p>' : '';
        return Response::html("<!doctype html><html><body><h1>{$status}</h1><p>{$escaped}</p>{$refLine}</body></html>", $status, $headers);
    }

    private function logMessage(string $level, string $message): void
    {
        $dir = $this->basePath('storage/logs');
        if (!is_dir($dir)) {
            @mkdir($dir, 0755, true);
        }

        $file = $dir . DIRECTORY_SEPARATOR . 'app-' . gmdate('Y-m-d') . '.log';
        $line = sprintf("[%s] %s: %s\n", gmdate('Y-m-d\TH:i:s\Z'), strtoupper($level), $message);
        @file_put_contents($file, $line, FILE_APPEND | LOCK_EX);
    }

    private function url(string $path): string
    {
        $base = $this->currentBasePath();
        return ($base !== '' ? $base : '') . '/' . ltrim($path, '/');
    }
}
