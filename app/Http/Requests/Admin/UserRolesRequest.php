<?php

namespace App\Http\Requests\Admin;

use App\Models\PortalRole;
use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

class UserRolesRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('manage-users') && PortalRole::isReady();
    }

    /** @return array<string, array<int, mixed>> */
    public function rules(): array
    {
        $roles = [...array_keys(User::ROLES), ...PortalRole::pluck('id')];
        $rules = [
            'roles' => ['bail', 'required', 'array', 'list', 'max:'.count($roles)],
            'roles.*' => ['bail', 'required', 'string', 'distinct', Rule::in($roles)],
        ];

        if ($this->user()->is($this->route('user'))) {
            $rules['roles'][] = Rule::contains(User::ROLE_ADMIN);
        }

        if ($this->isMethod('post')) {
            $rules += [
                'name' => ['required', 'string', 'max:120'],
                'username' => ['required', 'string', 'max:60', 'alpha_dash', 'unique:users,username'],
                'email' => ['required', 'email', 'max:160', 'unique:users,email'],
                'phone' => ['nullable', 'string', 'max:25'],
                'password' => ['required', 'string', Password::min(8)],
            ];
        }

        return $rules;
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'roles.required' => 'Select at least one role.',
            'roles.contains' => 'You cannot remove your own Administrator role.',
            'roles.*.in' => 'Choose a role from the list.',
            'roles.*.distinct' => 'Choose each role only once.',
        ];
    }
}
