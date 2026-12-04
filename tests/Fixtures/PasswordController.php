<?php

declare(strict_types=1);

namespace Igne\ApiDocs\Tests\Fixtures;

use Illuminate\Http\Response;

final class PasswordController
{
    public function update(UpdatePasswordRequest $request): Response
    {
        return response()->noContent();
    }
}
