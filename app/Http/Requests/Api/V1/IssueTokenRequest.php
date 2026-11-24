<?php

namespace App\Http\Requests\Api\V1;

use App\Enums\ApiTokenAbility;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class IssueTokenRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'email' => ['required', 'string', 'email'],
            'password' => ['required', 'string'],
            'device_name' => ['required', 'string', 'max:255'],
            'abilities' => ['sometimes', 'array'],
            'abilities.*' => ['string', Rule::enum(ApiTokenAbility::class)],
            'code' => ['nullable', 'string'],
        ];
    }

    /**
     * @return list<string>
     */
    public function abilities(): array
    {
        return $this->validated('abilities') ?: array_map(fn (ApiTokenAbility $ability) => $ability->value, ApiTokenAbility::cases());
    }
}
