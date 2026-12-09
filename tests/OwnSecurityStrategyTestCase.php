<?php

declare(strict_types=1);

namespace Igne\ApiDocs\Tests;

use Dedoc\Scramble\SecurityDocumentation\MiddlewareAuthSecurityStrategy;
use Dedoc\Scramble\Support\Generator\SecurityScheme;

/**
 * The application documents its security with Scramble's own security strategy.
 */
abstract class OwnSecurityStrategyTestCase extends TestCase
{
    protected function defineEnvironment($app): void
    {
        parent::defineEnvironment($app);

        $app['config']->set('scramble.security_strategy', [
            MiddlewareAuthSecurityStrategy::class,
            ['scheme' => SecurityScheme::http('bearer')->setDescription('A token of the application.')],
        ]);
    }
}
