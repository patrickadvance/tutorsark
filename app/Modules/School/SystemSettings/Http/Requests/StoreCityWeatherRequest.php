<?php

namespace App\Modules\School\SystemSettings\Http\Requests;

use App\Modules\School\SystemSettings\Enums\CityEnum;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreCityWeatherRequest extends FormRequest
{
    /**
     * Only administrators (or users with the weather settings permission) may add cities.
     */
    public function authorize(): bool
    {
        return $this->user()?->hasPermissionTo('manage_weather_settings') ?? false;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'name' => [
                'required',
                'string',
                'max:100',
                'unique:city_weather,name',
                Rule::in(CityEnum::names()),
            ],
            'country_code' => ['required', 'string', 'size:2'],
        ];
    }

    public function messages(): array
    {
        return [
            'name.required'    => 'City name is required.',
            'name.unique'      => 'This city is already in the system.',
            'name.in'          => 'The selected city is not in the supported city list.',
            'country_code.required' => 'Country code is required.',
            'country_code.size'     => 'Country code must be exactly 2 characters (e.g. NG).',
        ];
    }

    protected function prepareForValidation(): void
    {
        if ($this->country_code) {
            $this->merge(['country_code' => strtoupper($this->country_code)]);
        }
    }
}
