<?php

declare(strict_types=1);

namespace Igne\ApiDocs\Tests\Fixtures;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rules\Password;

/**
 * The password rule in every way a request uses it: the defaults of the application, the same
 * defaults as the only rule of an input, and written out with one requirement or only a length.
 * No comment sits above a rule: Scramble would document it as the description of the input.
 */
final class UpdatePasswordRequest extends FormRequest
{
    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'password' => ['required', 'string', Password::default(), 'confirmed'],
            'recovery_password' => [Password::required()],
            'pin' => [Password::min(6)->numbers()],
            'passphrase' => ['string', Password::min(20)],
        ];
    }
}
