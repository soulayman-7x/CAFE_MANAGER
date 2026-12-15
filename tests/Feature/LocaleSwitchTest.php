<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Services\AuthService;
use Core\Application;
use Core\Migrator;
use Core\Request;
use Database\Seeders\CoreSeeder;
use PDO;
use PHPUnit\Framework\TestCase;

final class LocaleSwitchTest extends TestCase
{
    private Application $app;
    private PDO $pdo;

    protected function setUp(): void
    {
        putenv('APP_ENV=testing');
        $_ENV['APP_ENV'] = 'testing';

        $root = dirname(__DIR__, 2);
        $this->app = new Application($root);
        $this->app->loadRoutes();

        $dbConfig = $this->app->config('database');
        $this->pdo = $this->app->database()->pdo();

        $migrator = new Migrator($this->pdo, $root . '/database/migrations', (string) $dbConfig['database']);
        $migrator->fresh(true);
        (new CoreSeeder())->seed($this->pdo, $this->app->config('permissions'));
    }

    public function testLocaleSwitchUpdatesHtmlLangAndDir(): void
    {
        // Default AR / RTL
        $arPage = $this->app->handle(new Request('GET', '/login'));
        $this->assertSame(200, $arPage->status());
        $this->assertStringContainsString('lang="ar" dir="rtl"', $arPage->body());

        $csrf = $this->app->session()->csrfToken();

        // Switch to FR / LTR
        $switchResp = $this->app->handle(new Request('POST', '/locale', '', [], [
            '_csrf_token' => $csrf,
            'locale' => 'fr',
            'redirect_to' => '/login',
        ]));
        $this->assertSame(302, $switchResp->status());
        $this->assertSame('/login', $switchResp->headers()['Location'] ?? '');

        $frPage = $this->app->handle(new Request('GET', '/login'));
        $this->assertSame(200, $frPage->status());
        $this->assertStringContainsString('lang="fr" dir="ltr"', $frPage->body());
        $this->assertStringContainsString('Connexion', $frPage->body());
    }

    public function testAuthenticatedLocaleSwitchPersistsToUserProfile(): void
    {
        /** @var AuthService $authService */
        $authService = $this->app->make(AuthService::class);
        $cred = 'Loc_' . bin2hex(random_bytes(6));
        $userId = $authService->installInitialOwner('locale_owner', 'Locale Owner', $cred, 'ar', false);
        $authService->attemptLogin('locale_owner', $cred, '127.0.0.1', 'PHPUnit');

        $csrf = $this->app->session()->csrfToken();
        $resp = $this->app->handle(new Request('POST', '/locale', '', [], [
            '_csrf_token' => $csrf,
            'locale' => 'fr',
            'redirect_to' => '//evil.example.com',
        ]));

        // Open redirect rejected; falls back safely to /dashboard
        $this->assertSame(302, $resp->status());
        $this->assertSame('/dashboard', $resp->headers()['Location'] ?? '');

        $savedLocale = $this->pdo->query("SELECT preferred_locale FROM users WHERE id = {$userId}")->fetchColumn();
        $this->assertSame('fr', $savedLocale);
    }
}
