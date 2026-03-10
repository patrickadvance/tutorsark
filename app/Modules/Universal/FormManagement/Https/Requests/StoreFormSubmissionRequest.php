<?php

namespace App\Modules\Universal\FormManagement\Https\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreFormSubmissionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $form = $this->route('form');
        $rules = [
            'responses' => ['required', 'array'],
            'metadata'  => ['nullable', 'array'],
        ];

        if ($form && ! $form->requires_authentication) {
            $rules['email'] = ['nullable', 'email', 'max:255'];
            $rules['name']  = ['nullable', 'string', 'max:255'];
        }

        if ($form) {
            foreach ($form->fields as $field) {
                $type = $field->inputType?->name ?? 'text';
                $key  = 'responses.' . $field->id;
                $base = $field->is_required ? ['required'] : ['nullable'];

                switch ($type) {
                    case 'file':
                        $fileRules = ['file'];
                        if ($field->max_size) {
                            $fileRules[] = 'max:' . $field->max_size;
                        }
                        if (! empty($field->allowed_types)) {
                            $mimes = collect($field->allowed_types)
                                ->map(fn ($t) => ltrim($t, '.'))
                                ->implode(',');
                            $fileRules[] = 'mimes:' . $mimes;
                        }
                        if ($field->multiple) {
                            $rules[$key]       = array_merge($base, ['array']);
                            $rules[$key . '.*'] = $fileRules;
                        } else {
                            $rules[$key] = array_merge($base, $fileRules);
                        }
                        break;

                    case 'email':
                        $rules[$key] = array_merge($base, ['string', 'email', 'max:255']);
                        break;

                    case 'number':
                    case 'range':
                        $rules[$key] = array_merge($base, ['numeric']);
                        break;

                    case 'select':
                    case 'radio':
                        $rules[$key] = array_merge($base, ['string']);
                        if (! empty($field->options)) {
                            $values = collect($field->options)->pluck('value')->filter()->implode(',');
                            if ($values) {
                                $rules[$key][] = 'in:' . $values;
                            }
                        }
                        break;

                    case 'checkbox':
                        $rules[$key] = array_merge($base, ['array']);
                        if (! empty($field->options)) {
                            $values = collect($field->options)->pluck('value')->filter()->implode(',');
                            if ($values) {
                                $rules[$key . '.*'] = ['string', 'in:' . $values];
                            }
                        }
                        break;

                    case 'date':
                        $rules[$key] = array_merge($base, ['date']);
                        break;

                    case 'time':
                        $rules[$key] = array_merge($base, ['date_format:H:i']);
                        break;

                    case 'datetime-local':
                        $rules[$key] = array_merge($base, ['date_format:Y-m-d\TH:i']);
                        break;

                    case 'textarea':
                    case 'text':
                    default:
                        $fieldRules = array_merge($base, ['string']);
                        if ($field->max_length) {
                            $fieldRules[] = 'max:' . $field->max_length;
                        }
                        $rules[$key] = $fieldRules;
                        break;
                }
            }
        }

        return $rules;
    }
}
