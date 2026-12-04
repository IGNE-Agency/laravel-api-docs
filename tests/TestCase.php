<?php

declare(strict_types=1);

namespace Igne\ApiDocs\Tests;

use Dedoc\Scramble\Infer\Context;
use Dedoc\Scramble\Scramble;
use Dedoc\Scramble\ScrambleServiceProvider;
use Igne\ApiDocs\ApiDocsServiceProvider;
use Igne\ApiDocs\Tests\Fixtures\ArticleNotPublished;
use Igne\ApiDocs\Tests\Fixtures\ArticleNotPublishedResponse;
use Igne\ApiDocs\Tests\Fixtures\ArticlePublishedResponse;
use Igne\ApiDocs\Tests\Fixtures\JsonArticlePublished;
use Illuminate\Foundation\Http\Middleware\ValidateCsrfToken;
use Illuminate\Validation\Rules\Password;
use Orchestra\Testbench\TestCase as Testbench;

/**
 * An application with Scramble, the package and the fixture routes. Nothing gives its errors a
 * shape of their own, so they are Laravel's.
 */
abstract class TestCase extends Testbench
{
    protected function setUp(): void
    {
        // Scramble keeps its extensions in statics, which would carry them from one test to the next.
        Scramble::$extensions = [];
        Context::reset();

        parent::setUp();
    }

    protected function tearDown(): void
    {
        // The defaults are a static of the rule: back to Laravel's own for the next test.
        Password::defaults(static fn (): null => null);

        parent::tearDown();
    }

    protected function getPackageProviders($app): array
    {
        return [ScrambleServiceProvider::class, ApiDocsServiceProvider::class];
    }

    protected function defineEnvironment($app): void
    {
        // The document is read without the access check of Scramble's own middleware.
        $app['config']->set('scramble.middleware', []);

        // The session and its cookies, for the routes of the `web` group.
        $app['config']->set('app.key', 'base64:'.base64_encode(str_repeat('k', 32)));

        // As a package binds its response contracts.
        $app->singleton(ArticlePublishedResponse::class, JsonArticlePublished::class);
        $app->singleton(ArticleNotPublishedResponse::class, ArticleNotPublished::class);

        // As an application excepts a path from the CSRF check in its bootstrap/app.php.
        ValidateCsrfToken::except(['api/fixtures/webhook']);

        // As an application sets its password defaults in a service provider.
        Password::defaults(static fn (): Password => Password::min(10)->max(64)->letters()->mixedCase()->numbers()->symbols()->uncompromised());
    }

    protected function defineRoutes($router): void
    {
        require __DIR__.'/Fixtures/routes.php';
    }

    /**
     * @return array<string, mixed>
     */
    protected function document(): array
    {
        return $this->getJson('/docs/api.json')->assertOk()->json();
    }
}
