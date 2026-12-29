<?php

namespace App\Modules\Administrator\Http\Requests;

use App\Models\State;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class StoreOrganizationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $merged = [];

        if ($this->has('slug')) {
            $merged['slug'] = strtolower(trim((string) $this->input('slug')));
        }

        if ($this->has('code')) {
            $code = trim((string) $this->input('code'));
            $merged['code'] = $code === '' ? null : $code;
        }

        foreach (['settings_json' => 'settings', 'metadata_json' => 'metadata'] as $jsonField => $targetField) {
            if ($this->has($jsonField)) {
                $raw = trim((string) $this->input($jsonField));
                if ($raw === '') {
                    $merged[$targetField] = null;
                } else {
                    $decoded = json_decode($raw, true);
                    if (json_last_error() === JSON_ERROR_NONE && is_array($decoded)) {
                        $merged[$targetField] = $decoded;
                    }
                }
            }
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
        return $this->baseRules();
    }

    /**
     * @return array<int, callable(Validator): void>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                foreach (['settings_json' => 'Settings JSON', 'metadata_json' => 'Metadata JSON'] as $field => $label) {
                    $raw = trim((string) $this->input($field, ''));
                    if ($raw !== '') {
                        $decoded = json_decode($raw, true);
                        if (json_last_error() !== JSON_ERROR_NONE || ! is_array($decoded)) {
                            $validator->errors()->add($field, "{$label} must be a valid JSON object or array.");
                        }
                    }
                }

                if (
                    $this->filled('state_id')
                    && $this->filled('country_id')
                    && ! $validator->errors()->has('state_id')
                    && ! $validator->errors()->has('country_id')
                ) {
                    $belongsToCountry = State::query()
                        ->whereKey($this->integer('state_id'))
                        ->where('country_id', $this->integer('country_id'))
                        ->exists();

                    if (! $belongsToCountry) {
                        $validator->errors()->add('state_id', 'The selected state does not belong to the selected country.');
                    }
                }
            },
        ];
    }

    /**
     * @return array<string, mixed>
     */
    protected function baseRules(?string $ignoreUuid = null): array
    {
        $slugUnique = Rule::unique('organizations', 'slug');
        $codeUnique = Rule::unique('organizations', 'code');

        if ($ignoreUuid !== null && $ignoreUuid !== '') {
            $slugUnique->ignore($ignoreUuid, 'uuid');
            $codeUnique->ignore($ignoreUuid, 'uuid');
        }

        return [
            'code' => ['nullable', 'string', 'max:50', $codeUnique],
            'name' => ['required', 'string', 'max:120'],
            'slug' => [
                'required',
                'string',
                'min:2',
                'max:63',
                'regex:/^[a-z0-9]+(?:-[a-z0-9]+)*$/',
                Rule::notIn(config('domains.reserved_subdomains', [])),
                $slugUnique,
            ],
            'organization_type' => ['nullable', 'string', 'max:100'],
            'excerpt' => ['nullable', 'string', 'max:1000'],
            'description' => ['nullable', 'string'],
            'logo' => ['nullable', 'string', 'max:255'],
            'logo_file' => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'website' => ['nullable', 'url', 'max:255'],
            'email' => ['nullable', 'email', 'max:255'],
            'phone' => ['nullable', 'string', 'max:30'],
            'alternate_phone' => ['nullable', 'string', 'max:30'],
            'tax_number' => ['nullable', 'string', 'max:100'],
            'registration_number' => ['nullable', 'string', 'max:100'],
            'address_line_1' => ['nullable', 'string', 'max:255'],
            'address_line_2' => ['nullable', 'string', 'max:255'],
            'state_id' => ['nullable', 'integer', 'exists:states,id'],
            'city_id' => ['nullable', 'integer', 'min:1'],
            'postal_code' => ['nullable', 'string', 'max:20'],
            'country_id' => ['nullable', 'integer', 'exists:countries,id'],
            'timezone' => ['nullable', 'string', 'max:100'],
            'currency' => ['nullable', 'string', 'max:10'],
            'locale' => ['nullable', 'string', 'max:20'],
            'date_format' => ['nullable', 'string', 'max:30'],
            'status' => ['nullable', 'string', 'in:active,inactive,pending,suspended'],
            'is_active' => ['sometimes', 'boolean'],
            'is_verified' => ['sometimes', 'boolean'],
            'verified_at' => ['nullable', 'date'],
            'settings' => ['nullable', 'array'],
            'metadata' => ['nullable', 'array'],
        ];
    }
}
