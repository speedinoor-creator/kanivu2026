<?php

namespace App\Http\Requests\Admin;

use App\Support\HomeContent;
use Illuminate\Foundation\Http\FormRequest;

class HomeSectionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('manage-cms');
    }

    /** @return array<string, array<int, string>> */
    public function rules(): array
    {
        $section = HomeContent::SECTIONS[$this->route('section')] ?? abort(404);
        $rules = [];
        foreach ($section['fields'] as $field => $default) {
            if (str_ends_with($field, '_image')) {
                $rules[$field] = ['sometimes', 'required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:4096'];
                $rules['restore_'.$field] = ['sometimes', 'boolean'];
            } elseif (str_ends_with($field, '_url')) {
                $rules[$field] = ['sometimes', 'required', 'string', 'max:500', 'regex:~^(?:/(?![/\\\\])|https?://[^/\s]+)[^\s\\\\]*$~i'];
            } elseif ($field === 'meals_number') {
                $rules[$field] = ['sometimes', 'required', 'integer', 'between:0,999999999'];
            } else {
                $rules[$field] = ['sometimes', 'nullable', 'string', 'max:2000'];
            }
        }

        return $rules;
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return ['regex' => 'Use a link starting with /, https:// or http://.'];
    }
}
