<?php

namespace App\Modules\Authentication\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class RegisterRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $merged = [];

        if ($this->has('email')) {
            $merged['email'] = strtolower(trim((string) $this->input('email')));
        }

        if ($this->has('organization_slug')) {
            $slug = strtolower(trim((string) $this->input('organization_slug')));
            $merged['organization_slug'] = $slug === '' ? null : $slug;
        }

        if ($this->has('organization_name')) {
            $name = trim((string) $this->input('organization_name'));
            $merged['organization_name'] = $name === '' ? null : $name;
        }

        if ($merged !== []) {
            $this->merge($merged);
        }
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:users,email'],
            'mobile' => ['required', 'string', 'max:20'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
            'device_name' => ['sometimes', 'string', 'max:100'],
            'organization_name' => ['sometimes', 'nullable', 'string', 'max:120'],
            'organization_slug' => [
                'required_with:organization_name',
                'nullable',
                'string',
                'min:2',
                'max:63',
                'regex:/^[a-z0-9]+(?:-[a-z0-9]+)*$/',
                Rule::notIn(config('domains.reserved_subdomains', [])),
                'unique:organizations,slug',
            ],
            'organization_type' => ['sometimes', 'nullable', 'string', 'max:100'],
            'timezone' => ['sometimes', 'nullable', 'string', 'max:100'],
            'currency' => ['sometimes', 'nullable', 'string', 'max:10'],
            'locale' => ['sometimes', 'nullable', 'string', 'max:20'],
        ];
    }
}
