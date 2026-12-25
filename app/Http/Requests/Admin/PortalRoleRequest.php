<?php

namespace App\Http\Requests\Admin;

use App\Models\PortalRole;
use App\Models\User;
use Closure;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class PortalRoleRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('manage-users') && PortalRole::isReady();
    }

    protected function prepareForValidation(): void
    {
        if (is_array($this->input('permissions'))) {
            $this->merge(['permissions' => array_filter(
                $this->input('permissions'),
                fn (mixed $level): bool => $level !== null && $level !== '',
            )]);
        }
    }

    /** @return array<string, array<int, mixed>> */
    public function rules(): array
    {
        return [
            'name' => [
                'bail', 'required', 'string', 'max:60',
                Rule::unique(PortalRole::class, 'name')->ignore($this->route('role')),
                function (string $attribute, string $value, Closure $fail): void {
                    $reserved = [...array_keys(User::ROLES), ...array_values(User::ROLES), 'Super Admin'];
                    if (in_array(Str::lower(Str::squish($value)), array_map('strtolower', $reserved), true)) {
                        $fail('Choose a different name from the built-in roles.');
                    }
                },
            ],
            'permissions' => ['bail', 'required', 'array:'.implode(',', array_keys(PortalRole::PAGES))],
            'permissions.*' => ['bail', 'required', 'string', Rule::in(['read', 'full'])],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'permissions.required' => 'Give this role access to at least one page.',
            'permissions.array' => 'Choose only the pages listed here.',
            'permissions.*.in' => 'Choose Read only or Full access for each allowed page.',
        ];
    }
}
