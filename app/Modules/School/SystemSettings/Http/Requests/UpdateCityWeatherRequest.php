<?php

namespace App\Modules\School\SystemSettings\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdateCityWeatherRequest extends FormRequest
{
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
            'name'         => ['sometimes', 'string', 'max:100',
                               'unique:city_weather,name,' . $this->route('cityWeather')?->id],
            'country_code' => ['sometimes', 'string', 'size:2'],
        ];
    }

    public function messages(): array
    {
        return [
            'name.unique'       => 'Another city with this name already exists.',
            'country_code.size' => 'Country code must be exactly 2 characters (e.g. NG).',
        ];
    }

    protected function prepareForValidation(): void
    {
        if ($this->country_code) {
            $this->merge(['country_code' => strtoupper($this->country_code)]);
        }
    }
}
