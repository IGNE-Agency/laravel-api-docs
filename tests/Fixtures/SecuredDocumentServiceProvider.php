<?php

declare(strict_types=1);

namespace Igne\ApiDocs\Tests\Fixtures;

use Dedoc\Scramble\Scramble;
use Dedoc\Scramble\Support\Generator\OpenApi;
use Dedoc\Scramble\Support\Generator\SecurityScheme;
use Illuminate\Support\ServiceProvider;

/**
 * As an application secures its document in a service provider, the way Scramble's documentation
 * shows.
 */
final class SecuredDocumentServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        Scramble::afterOpenApiGenerated(static function (OpenApi $openApi): void {
            $openApi->secure(SecurityScheme::http('bearer')->setDescription('A token of the application.'));
        });
    }
}
