<?php

declare(strict_types=1);

namespace Igne\ApiDocs\Tests;

use Igne\ApiDocs\Tests\Fixtures\SecuredDocumentServiceProvider;

/**
 * The application puts a security scheme on the document itself (see
 * {@see SecuredDocumentServiceProvider}).
 */
abstract class SecuredDocumentTestCase extends TestCase
{
    protected function getPackageProviders($app): array
    {
        return [...parent::getPackageProviders($app), SecuredDocumentServiceProvider::class];
    }
}
