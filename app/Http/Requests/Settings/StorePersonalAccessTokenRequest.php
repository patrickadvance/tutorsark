<?php

namespace App\Http\Requests\Settings;

use App\Enums\ApiTokenAbility;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StorePersonalAccessTokenRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'scopes' => ['sometimes', 'array'],
            'scopes.*' => ['string', Rule::enum(ApiTokenAbility::class)],
        ];
    }

    public function messages(): array
    {
        return [
            'name.required' => 'The token name is required.',
            'name.string' => 'The token name must be a string.',
            'name.max' => 'The token name must not exceed 255 characters.',
            'scopes.array' => 'The scopes must be an array.',
            'scopes.*.string' => 'Each scope must be a string.',
        ];
    }

    public function attributes(): array
    {
        return [
            'name' => 'token name',
            'scopes' => 'scopes',
            'scopes.*' => 'scope',
        ];
    }

    public function getTokenName(): string
    {
        return $this->validated('name');
    }

    public function getScopes(): array
    {
        return $this->validated('scopes', []);
    }
}
