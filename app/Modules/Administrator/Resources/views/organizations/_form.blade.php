@php
    $org = $organization ?? null;
    $baseDomain = config('domains.base', 'crm.local');

    $settingsJsonValue = old('settings_json');
    if ($settingsJsonValue === null && $org && is_array($org->settings)) {
        $settingsJsonValue = json_encode($org->settings, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);
    }

    $metadataJsonValue = old('metadata_json');
    if ($metadataJsonValue === null && $org && is_array($org->metadata)) {
        $metadataJsonValue = json_encode($org->metadata, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);
    }

    $verifiedAtValue = old('verified_at');
    if ($verifiedAtValue === null && $org?->verified_at) {
        $verifiedAtValue = $org->verified_at->format('Y-m-d\TH:i');
    }
@endphp

@if ($errors->any())
    <div class="alert alert-danger alert-dismissible fade show" role="alert">
        <strong>Please fix the following errors:</strong>
        <ul class="mb-0 mt-1">
            @foreach ($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
    </div>
@endif

<div class="row g-4">
    <!-- Left Column -->
    <div class="col-lg-8">
        <!-- Identity & Branding -->
        <div class="card mb-4">
            <div class="card-header">
                <h5 class="card-title mb-0">Identity &amp; Profile</h5>
            </div>
            <div class="card-body">
                <div class="row g-3">
                    <div class="col-md-8">
                        <label for="org-name" class="form-label">Organization Name <span class="text-danger">*</span></label>
                        <input
                            type="text"
                            id="org-name"
                            name="name"
                            value="{{ old('name', $org?->name) }}"
                            class="form-control @error('name') is-invalid @enderror"
                            placeholder="Acme Corp"
                            required
                            maxlength="120"
                        />
                        @error('name')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="col-md-4">
                        <label for="org-code" class="form-label">Code</label>
                        <input
                            type="text"
                            id="org-code"
                            name="code"
                            value="{{ old('code', $org?->code) }}"
                            class="form-control @error('code') is-invalid @enderror"
                            placeholder="ORG-001"
                            maxlength="50"
                        />
                        @error('code')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="col-md-7">
                        <label for="org-slug" class="form-label">Subdomain Slug <span class="text-danger">*</span></label>
                        <div class="input-group">
                            <input
                                type="text"
                                id="org-slug"
                                name="slug"
                                value="{{ old('slug', $org?->slug) }}"
                                class="form-control @error('slug') is-invalid @enderror"
                                placeholder="acme-corp"
                                required
                                minlength="2"
                                maxlength="63"
                                pattern="[a-z0-9]+(?:-[a-z0-9]+)*"
                            />
                            <span class="input-group-text">.{{ $baseDomain }}</span>
                        </div>
                        <div class="form-text">Lowercase letters, numbers, and hyphens only.</div>
                        @error('slug')
                            <div class="invalid-feedback d-block">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="col-md-5">
                        <label for="org-type" class="form-label">Organization Type</label>
                        <select
                            id="org-type"
                            name="organization_type"
                            class="form-select @error('organization_type') is-invalid @enderror"
                        >
                            <option value="">Select type...</option>
                            @foreach ($organizationTypes as $typeKey => $typeLabel)
                                <option value="{{ $typeKey }}" @selected(old('organization_type', $org?->organization_type) === $typeKey)>
                                    {{ $typeLabel }}
                                </option>
                            @endforeach
                        </select>
                        @error('organization_type')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="col-12">
                        <label for="org-excerpt" class="form-label">Excerpt</label>
                        <textarea
                            id="org-excerpt"
                            name="excerpt"
                            rows="2"
                            maxlength="1000"
                            class="form-control @error('excerpt') is-invalid @enderror"
                            placeholder="Short summary of the organization..."
                        >{{ old('excerpt', $org?->excerpt) }}</textarea>
                        @error('excerpt')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="col-12">
                        <label for="org-description" class="form-label">Description</label>
                        <textarea
                            id="org-description"
                            name="description"
                            rows="4"
                            class="form-control @error('description') is-invalid @enderror"
                            placeholder="Detailed overview..."
                        >{{ old('description', $org?->description) }}</textarea>
                        @error('description')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>
                </div>
            </div>
        </div>

        <!-- Contact & Legal Registration -->
        <div class="card mb-4">
            <div class="card-header">
                <h5 class="card-title mb-0">Contact &amp; Legal Information</h5>
            </div>
            <div class="card-body">
                <div class="row g-3">
                    <div class="col-md-6">
                        <label for="org-email" class="form-label">Email</label>
                        <input
                            type="email"
                            id="org-email"
                            name="email"
                            value="{{ old('email', $org?->email) }}"
                            class="form-control @error('email') is-invalid @enderror"
                            placeholder="contact@organization.com"
                        />
                        @error('email')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="col-md-6">
                        <label for="org-website" class="form-label">Website</label>
                        <input
                            type="url"
                            id="org-website"
                            name="website"
                            value="{{ old('website', $org?->website) }}"
                            class="form-control @error('website') is-invalid @enderror"
                            placeholder="https://organization.com"
                        />
                        @error('website')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="col-md-6">
                        <label for="org-phone" class="form-label">Phone</label>
                        <input
                            type="text"
                            id="org-phone"
                            name="phone"
                            value="{{ old('phone', $org?->phone) }}"
                            class="form-control @error('phone') is-invalid @enderror"
                            placeholder="+1 555 0100"
                            maxlength="30"
                        />
                        @error('phone')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="col-md-6">
                        <label for="org-alternate-phone" class="form-label">Alternate Phone</label>
                        <input
                            type="text"
                            id="org-alternate-phone"
                            name="alternate_phone"
                            value="{{ old('alternate_phone', $org?->alternate_phone) }}"
                            class="form-control @error('alternate_phone') is-invalid @enderror"
                            placeholder="+1 555 0101"
                            maxlength="30"
                        />
                        @error('alternate_phone')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="col-md-6">
                        <label for="org-tax-number" class="form-label">Tax Number (GST / VAT / EIN)</label>
                        <input
                            type="text"
                            id="org-tax-number"
                            name="tax_number"
                            value="{{ old('tax_number', $org?->tax_number) }}"
                            class="form-control @error('tax_number') is-invalid @enderror"
                            maxlength="100"
                        />
                        @error('tax_number')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="col-md-6">
                        <label for="org-registration-number" class="form-label">Registration Number</label>
                        <input
                            type="text"
                            id="org-registration-number"
                            name="registration_number"
                            value="{{ old('registration_number', $org?->registration_number) }}"
                            class="form-control @error('registration_number') is-invalid @enderror"
                            maxlength="100"
                        />
                        @error('registration_number')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>
                </div>
            </div>
        </div>

        <!-- Address -->
        <div class="card mb-4">
            <div class="card-header">
                <h5 class="card-title mb-0">Address &amp; Location</h5>
            </div>
            <div class="card-body">
                <div class="row g-3">
                    <div class="col-md-6">
                        <label for="org-address-1" class="form-label">Address Line 1</label>
                        <input
                            type="text"
                            id="org-address-1"
                            name="address_line_1"
                            value="{{ old('address_line_1', $org?->address_line_1) }}"
                            class="form-control @error('address_line_1') is-invalid @enderror"
                        />
                        @error('address_line_1')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="col-md-6">
                        <label for="org-address-2" class="form-label">Address Line 2</label>
                        <input
                            type="text"
                            id="org-address-2"
                            name="address_line_2"
                            value="{{ old('address_line_2', $org?->address_line_2) }}"
                            class="form-control @error('address_line_2') is-invalid @enderror"
                        />
                        @error('address_line_2')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="col-md-6">
                        <label for="org-country-id" class="form-label">Country</label>
                        <select
                            id="org-country-id"
                            name="country_id"
                            class="form-select @error('country_id') is-invalid @enderror"
                        >
                            <option value="">Select country...</option>
                            @foreach ($countries as $country)
                                <option
                                    value="{{ $country->id }}"
                                    data-timezone="{{ $country->timezone }}"
                                    data-currency="{{ $country->currency }}"
                                    data-dial-code="{{ $country->dial_code }}"
                                    @selected((string) old('country_id', $org?->country_id) === (string) $country->id)
                                >
                                    {{ $country->name }} ({{ $country->code }}{{ $country->dial_code ? ' '.$country->dial_code : '' }})
                                </option>
                            @endforeach
                        </select>
                        @error('country_id')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="col-md-6">
                        <label for="org-state-id" class="form-label">State</label>
                        <select
                            id="org-state-id"
                            name="state_id"
                            class="form-select @error('state_id') is-invalid @enderror"
                        >
                            <option value="">Select state...</option>
                            @foreach ($states as $state)
                                <option
                                    value="{{ $state->id }}"
                                    data-country-id="{{ $state->country_id }}"
                                    @selected((string) old('state_id', $org?->state_id) === (string) $state->id)
                                >
                                    {{ $state->name }} ({{ $state->code }})
                                </option>
                            @endforeach
                        </select>
                        @error('state_id')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="col-md-6">
                        <label for="org-city-id" class="form-label">City ID</label>
                        <input
                            type="number"
                            min="1"
                            id="org-city-id"
                            name="city_id"
                            value="{{ old('city_id', $org?->city_id) }}"
                            class="form-control @error('city_id') is-invalid @enderror"
                        />
                        @error('city_id')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="col-md-6">
                        <label for="org-postal-code" class="form-label">Postal Code</label>
                        <input
                            type="text"
                            id="org-postal-code"
                            name="postal_code"
                            value="{{ old('postal_code', $org?->postal_code) }}"
                            class="form-control @error('postal_code') is-invalid @enderror"
                            maxlength="20"
                        />
                        @error('postal_code')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>
                </div>
            </div>
        </div>

        <!-- Settings & Metadata JSON -->
        <div class="card mb-4">
            <div class="card-header">
                <h5 class="card-title mb-0">Settings &amp; Metadata</h5>
            </div>
            <div class="card-body">
                <div class="row g-3">
                    <div class="col-md-6">
                        <label for="org-settings-json" class="form-label">Settings (JSON)</label>
                        <textarea
                            id="org-settings-json"
                            name="settings_json"
                            rows="4"
                            class="form-control font-monospace @error('settings_json') is-invalid @enderror"
                            placeholder='{"theme": "default"}'
                        >{{ $settingsJsonValue }}</textarea>
                        @error('settings_json')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="col-md-6">
                        <label for="org-metadata-json" class="form-label">Metadata (JSON)</label>
                        <textarea
                            id="org-metadata-json"
                            name="metadata_json"
                            rows="4"
                            class="form-control font-monospace @error('metadata_json') is-invalid @enderror"
                            placeholder='{"source": "admin"}'
                        >{{ $metadataJsonValue }}</textarea>
                        @error('metadata_json')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Right Column -->
    <div class="col-lg-4">
        <!-- Status & Verification -->
        <div class="card mb-4">
            <div class="card-header">
                <h5 class="card-title mb-0">Status &amp; Verification</h5>
            </div>
            <div class="card-body">
                <div class="mb-3">
                    <label for="org-status" class="form-label">Workflow Status</label>
                    <select id="org-status" name="status" class="form-select @error('status') is-invalid @enderror">
                        @foreach ($statuses as $statusKey => $statusLabel)
                            <option value="{{ $statusKey }}" @selected(old('status', $org?->status ?? 'active') === $statusKey)>
                                {{ $statusLabel }}
                            </option>
                        @endforeach
                    </select>
                    @error('status')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>

                <div class="form-check form-switch mb-3">
                    <input type="hidden" name="is_active" value="0" />
                    <input
                        class="form-check-input"
                        type="checkbox"
                        id="org-is-active"
                        name="is_active"
                        value="1"
                        @checked(old('is_active', $org?->is_active ?? true))
                    />
                    <label class="form-check-label" for="org-is-active">Active tenant workspace</label>
                </div>

                <div class="form-check form-switch mb-3">
                    <input type="hidden" name="is_verified" value="0" />
                    <input
                        class="form-check-input"
                        type="checkbox"
                        id="org-is-verified"
                        name="is_verified"
                        value="1"
                        @checked(old('is_verified', $org?->is_verified ?? false))
                    />
                    <label class="form-check-label" for="org-is-verified">Verified organization</label>
                </div>

                <div>
                    <label for="org-verified-at" class="form-label">Verified At</label>
                    <input
                        type="datetime-local"
                        id="org-verified-at"
                        name="verified_at"
                        value="{{ $verifiedAtValue }}"
                        class="form-control @error('verified_at') is-invalid @enderror"
                    />
                    <div class="form-text">Auto-set when verified if left empty.</div>
                    @error('verified_at')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>
            </div>
        </div>

        <!-- Localization -->
        <div class="card mb-4">
            <div class="card-header">
                <h5 class="card-title mb-0">Localization</h5>
            </div>
            <div class="card-body">
                <div class="mb-3">
                    <label for="org-timezone" class="form-label">Timezone</label>
                    <select id="org-timezone" name="timezone" class="form-select @error('timezone') is-invalid @enderror">
                        @foreach ($timezones as $tz)
                            <option value="{{ $tz->value }}" @selected(old('timezone', $org?->timezone ?? 'UTC') === $tz->value)>
                                {{ $tz->name }}
                            </option>
                        @endforeach
                    </select>
                    @error('timezone')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>

                <div class="mb-3">
                    <label for="org-currency" class="form-label">Currency</label>
                    <select id="org-currency" name="currency" class="form-select @error('currency') is-invalid @enderror">
                        @foreach ($currencies as $currencyCode)
                            <option value="{{ $currencyCode }}" @selected(old('currency', $org?->currency ?? 'USD') === $currencyCode)>
                                {{ $currencyCode }}
                            </option>
                        @endforeach
                    </select>
                    @error('currency')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>

                <div class="mb-3">
                    <label for="org-locale" class="form-label">Locale</label>
                    <select id="org-locale" name="locale" class="form-select @error('locale') is-invalid @enderror">
                        @foreach ($locales as $localeKey => $localeLabel)
                            <option value="{{ $localeKey }}" @selected(old('locale', $org?->locale ?? 'en') === $localeKey)>
                                {{ $localeLabel }}
                            </option>
                        @endforeach
                    </select>
                    @error('locale')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>

                <div>
                    <label for="org-date-format" class="form-label">Date Format</label>
                    <select id="org-date-format" name="date_format" class="form-select @error('date_format') is-invalid @enderror">
                        @foreach ($dateFormats as $format)
                            <option value="{{ $format }}" @selected(old('date_format', $org?->date_format ?? 'Y-m-d') === $format)>
                                {{ $format }} ({{ now()->format($format) }})
                            </option>
                        @endforeach
                    </select>
                    @error('date_format')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>
            </div>
        </div>

        <!-- Logo -->
        <div class="card mb-4">
            <div class="card-header">
                <h5 class="card-title mb-0">Logo</h5>
            </div>
            <div class="card-body">
                @if ($org?->logo)
                    <div class="mb-3 text-center">
                        <img
                            src="{{ str_starts_with($org->logo, 'http') ? $org->logo : asset($org->logo) }}"
                            alt="{{ $org->name }}"
                            class="img-thumbnail"
                            style="max-height: 110px"
                        />
                    </div>
                @endif

                <div class="mb-3">
                    <label for="org-logo-file" class="form-label">Upload Logo</label>
                    <input
                        type="file"
                        id="org-logo-file"
                        name="logo_file"
                        accept=".jpg,.jpeg,.png,.webp"
                        class="form-control @error('logo_file') is-invalid @enderror"
                    />
                    @error('logo_file')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>

                <div>
                    <label for="org-logo-path" class="form-label">Or Logo URL / Path</label>
                    <input
                        type="text"
                        id="org-logo-path"
                        name="logo"
                        value="{{ old('logo', $org?->logo) }}"
                        class="form-control @error('logo') is-invalid @enderror"
                        placeholder="assets/logo.png or https://..."
                    />
                    @error('logo')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>
            </div>
        </div>

        <!-- Submit Actions -->
        <div class="card">
            <div class="card-body d-grid gap-2">
                <button type="submit" class="btn btn-primary">{{ $submitLabel }}</button>
                <a href="{{ route('admin.organizations.index') }}" class="btn btn-outline-secondary">Cancel</a>
            </div>
        </div>
    </div>
</div>

@section('script')
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const nameInput = document.getElementById('org-name');
            const slugInput = document.getElementById('org-slug');

            if (nameInput && slugInput) {
                let slugEdited = slugInput.value.trim() !== '';

                slugInput.addEventListener('input', function () {
                    slugEdited = slugInput.value.trim() !== '';
                });

                nameInput.addEventListener('input', function () {
                    if (slugEdited) {
                        return;
                    }

                    slugInput.value = nameInput.value
                        .toLowerCase()
                        .trim()
                        .replace(/[^a-z0-9]+/g, '-')
                        .replace(/^-+|-+$/g, '')
                        .slice(0, 63);
                });
            }

            const countrySelect = document.getElementById('org-country-id');
            const stateSelect = document.getElementById('org-state-id');
            const timezoneSelect = document.getElementById('org-timezone');
            const currencySelect = document.getElementById('org-currency');

            const allStateOptions = stateSelect
                ? Array.from(stateSelect.options)
                    .filter(option => option.value !== '')
                    .map(option => ({
                        value: option.value,
                        label: option.textContent.trim(),
                        countryId: option.getAttribute('data-country-id') || '',
                    }))
                : [];

            function syncStateOptions(preserveSelection) {
                if (!stateSelect) {
                    return;
                }

                const selectedCountryId = countrySelect ? countrySelect.value : '';
                const currentStateId = stateSelect.value;

                const matchingStates = selectedCountryId === ''
                    ? allStateOptions
                    : allStateOptions.filter(state => state.countryId === selectedCountryId);

                stateSelect.innerHTML = '';

                const placeholder = document.createElement('option');
                placeholder.value = '';
                placeholder.textContent = selectedCountryId !== '' && matchingStates.length === 0
                    ? 'No states available for selected country'
                    : 'Select state...';
                stateSelect.appendChild(placeholder);

                let hasMatchingCurrent = false;
                matchingStates.forEach(function (state) {
                    const option = document.createElement('option');
                    option.value = state.value;
                    option.textContent = state.label;
                    option.setAttribute('data-country-id', state.countryId);

                    if (preserveSelection && currentStateId !== '' && state.value === currentStateId) {
                        option.selected = true;
                        hasMatchingCurrent = true;
                    }

                    stateSelect.appendChild(option);
                });

                if (!hasMatchingCurrent) {
                    stateSelect.value = '';
                }
            }

            if (stateSelect) {
                syncStateOptions(true);

                stateSelect.addEventListener('change', function () {
                    const selectedState = stateSelect.options[stateSelect.selectedIndex];
                    const stateCountryId = selectedState ? selectedState.getAttribute('data-country-id') : '';

                    if (countrySelect && stateCountryId && countrySelect.value === '') {
                        countrySelect.value = stateCountryId;
                        countrySelect.dispatchEvent(new Event('change'));
                    }
                });
            }

            if (countrySelect) {
                countrySelect.addEventListener('change', function () {
                    syncStateOptions(true);

                    const selected = countrySelect.options[countrySelect.selectedIndex];
                    if (!selected || !selected.value) {
                        return;
                    }

                    const tz = selected.getAttribute('data-timezone');
                    const curr = selected.getAttribute('data-currency');

                    if (tz && timezoneSelect && Array.from(timezoneSelect.options).some(opt => opt.value === tz)) {
                        timezoneSelect.value = tz;
                    }

                    if (curr && currencySelect && Array.from(currencySelect.options).some(opt => opt.value === curr)) {
                        currencySelect.value = curr;
                    }
                });
            }
        });
    </script>
@endsection
