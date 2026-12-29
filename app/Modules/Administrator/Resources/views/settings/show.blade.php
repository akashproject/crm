<x-admin-layout>
    <x-slot:title>
        Settings — {{ config('app.name', 'CRM') }}
    </x-slot:title>

    <div class="row">
        <div class="col-md-12">
            @if ($errors->any())
                <div class="alert alert-danger alert-dismissible fade show" role="alert">
                    <ul class="mb-0">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                </div>
            @endif

            <form id="formAccountSettings" method="POST" action="{{ route('admin.settings.save') }}" enctype="multipart/form-data">
                @csrf

                <div class="nav-align-top mb-4">
                    <ul class="nav nav-pills flex-column flex-md-row mb-3" role="tablist">
                        <li class="nav-item">
                            <button
                                type="button"
                                class="nav-link active"
                                role="tab"
                                data-bs-toggle="tab"
                                data-bs-target="#navs-pills-justified-home"
                                aria-controls="navs-pills-justified-home"
                                aria-selected="true"
                            >
                                <i class="tf-icons bx bx-home me-1"></i> General Settings
                            </button>
                        </li>
                        <li class="nav-item">
                            <button
                                type="button"
                                class="nav-link"
                                role="tab"
                                data-bs-toggle="tab"
                                data-bs-target="#navs-pills-justified-profile"
                                aria-controls="navs-pills-justified-profile"
                                aria-selected="false"
                            >
                                <i class="tf-icons bx bx-user me-1"></i> Contact Settings
                            </button>
                        </li>
                        <li class="nav-item">
                            <button
                                type="button"
                                class="nav-link"
                                role="tab"
                                data-bs-toggle="tab"
                                data-bs-target="#navs-pills-justified-messages"
                                aria-controls="navs-pills-justified-messages"
                                aria-selected="false"
                            >
                                <i class="tf-icons bx bx-message-square me-1"></i> Social Settings
                            </button>
                        </li>
                        <li class="nav-item">
                            <button
                                type="button"
                                class="nav-link"
                                role="tab"
                                data-bs-toggle="tab"
                                data-bs-target="#payment_settings"
                                aria-controls="payment_settings"
                                aria-selected="false"
                            >
                                <i class="tf-icons bx bx-credit-card me-1"></i> Payment Setting
                            </button>
                        </li>
                        <li class="nav-item">
                            <button
                                type="button"
                                class="nav-link"
                                role="tab"
                                data-bs-toggle="tab"
                                data-bs-target="#navs-pills-justified-seo"
                                aria-controls="navs-pills-justified-seo"
                                aria-selected="false"
                            >
                                <i class="tf-icons bx bx-search-alt me-1"></i> SEO Settings
                            </button>
                        </li>
                    </ul>

                    <div class="tab-content">
                        <!-- General Settings -->
                        <div class="tab-pane fade show active" id="navs-pills-justified-home" role="tabpanel">
                            <div class="card-body">
                                <div class="d-flex flex-column flex-md-row gap-4">
                                    <div class="d-flex align-items-start align-items-sm-center gap-4">
                                        <img
                                            src="{{ ! empty($settings['header_logo']) ? asset($settings['header_logo']) : asset('assets/administrator/img/avatars/1.png') }}"
                                            alt="Header Logo"
                                            class="d-block rounded object-fit-cover"
                                            height="100"
                                            width="100"
                                            id="uploadedHeaderLogo"
                                        />
                                        <div class="button-wrapper">
                                            <label for="header_logo" class="btn btn-primary me-2 mb-3" tabindex="0">
                                                <span class="d-none d-sm-block">Upload Header Logo</span>
                                                <i class="bx bx-upload d-block d-sm-none"></i>
                                                <x-input
                                                    type="file"
                                                    id="header_logo"
                                                    name="header_logo"
                                                    class="account-file-input"
                                                    hidden
                                                    accept="image/png, image/jpeg, image/webp, image/gif"
                                                />
                                            </label>
                                            <p class="text-muted mb-0">Allowed JPG, GIF, WEBP or PNG. Max size of 1MB</p>
                                        </div>
                                    </div>

                                    <div class="d-flex align-items-start align-items-sm-center gap-4">
                                        <img
                                            src="{{ ! empty($settings['footer_logo']) ? asset($settings['footer_logo']) : asset('assets/administrator/img/avatars/1.png') }}"
                                            alt="Footer Logo"
                                            class="d-block rounded object-fit-cover"
                                            height="100"
                                            width="100"
                                            id="uploadedFooterLogo"
                                        />
                                        <div class="button-wrapper">
                                            <label for="footer_logo" class="btn btn-primary me-2 mb-3" tabindex="0">
                                                <span class="d-none d-sm-block">Upload Footer Logo</span>
                                                <i class="bx bx-upload d-block d-sm-none"></i>
                                                <x-input
                                                    type="file"
                                                    id="footer_logo"
                                                    name="footer_logo"
                                                    class="account-file-input"
                                                    hidden
                                                    accept="image/png, image/jpeg, image/webp, image/gif"
                                                />
                                            </label>
                                            <p class="text-muted mb-0">Allowed JPG, GIF, WEBP or PNG. Max size of 1MB</p>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <hr class="my-0" />

                            <div class="card-body">
                                <div class="row">
                                    <div class="mb-3 col-12">
                                        <x-label for="web_title" :value="__('Website Title')" />
                                        <x-input
                                            type="text"
                                            name="web_title"
                                            id="web_title"
                                            :value="old('web_title', $settings['web_title'] ?? config('app.name', 'CRM'))"
                                            autofocus
                                        />
                                    </div>
                                    <div class="mb-3 col-md-4">
                                        <x-label for="timezone" :value="__('Timezone')" />
                                        <x-select name="timezone" id="timezone">
                                            <option value="UTC" @selected(old('timezone', $settings['timezone'] ?? 'UTC') === 'UTC')>UTC</option>
                                            @foreach ($timezones as $timezone)
                                                <option value="{{ $timezone->value }}" @selected(old('timezone', $settings['timezone'] ?? '') === $timezone->value)>
                                                    {{ $timezone->name }}
                                                </option>
                                            @endforeach
                                        </x-select>
                                    </div>
                                    <div class="mb-3 col-md-4">
                                        <x-label for="enable_otp" :value="__('Enable OTP')" />
                                        <x-select id="enable_otp" name="enable_otp">
                                            <option value="">Enable OTP</option>
                                            <option value="1" @selected(old('enable_otp', $settings['enable_otp'] ?? '') === '1')>Yes</option>
                                            <option value="0" @selected(old('enable_otp', $settings['enable_otp'] ?? '') === '0')>No</option>
                                        </x-select>
                                    </div>
                                    <div class="mb-3 col-md-4">
                                        <x-label for="pagination" :value="__('Pagination Count')" />
                                        <x-input
                                            type="number"
                                            name="pagination"
                                            id="pagination"
                                            :value="old('pagination', $settings['pagination'] ?? '15')"
                                        />
                                    </div>
                                    <div class="mb-3 col-md-6">
                                        <x-label for="razorpay_key" :value="__('Razorpay Key')" />
                                        <x-input
                                            type="text"
                                            name="razorpay_key"
                                            id="razorpay_key"
                                            :value="old('razorpay_key', $settings['razorpay_key'] ?? '')"
                                        />
                                    </div>
                                    <div class="mb-3 col-md-6">
                                        <x-label for="razorpay_secret" :value="__('Razorpay Secret')" />
                                        <x-input
                                            type="text"
                                            name="razorpay_secret"
                                            id="razorpay_secret"
                                            :value="old('razorpay_secret', $settings['razorpay_secret'] ?? '')"
                                        />
                                    </div>
                                    <div class="mb-3 col-12">
                                        <x-label for="footer_about" :value="__('Footer About')" />
                                        <x-textarea name="footer_about" id="footer_about">{{ old('footer_about', $settings['footer_about'] ?? '') }}</x-textarea>
                                    </div>
                                    <div class="mb-3 col-12">
                                        <x-label for="footer_description" :value="__('Footer Description')" />
                                        <x-textarea
                                            class="form-control editor"
                                            name="footer_description"
                                            id="footer_description"
                                        >{{ old('footer_description', $settings['footer_description'] ?? '') }}</x-textarea>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Contact Settings -->
                        <div class="tab-pane fade" id="navs-pills-justified-profile" role="tabpanel">
                            <h5 class="card-header">Contact Information</h5>
                            <div class="card-body">
                                <div class="row">
                                    <div class="mb-3 col-md-6">
                                        <x-label for="mobile" :value="__('Mobile Number')" />
                                        <x-input
                                            type="text"
                                            name="mobile"
                                            id="mobile"
                                            :value="old('mobile', $settings['mobile'] ?? '')"
                                        />
                                    </div>
                                    <div class="mb-3 col-md-6">
                                        <x-label for="alternative_mobile" :value="__('Alternative Mobile Number')" />
                                        <x-input
                                            type="text"
                                            name="alternative_mobile"
                                            id="alternative_mobile"
                                            :value="old('alternative_mobile', $settings['alternative_mobile'] ?? '')"
                                        />
                                    </div>
                                    <div class="mb-3 col-md-6">
                                        <x-label for="email" :value="__('Email Address')" />
                                        <x-input
                                            id="email"
                                            type="email"
                                            name="email"
                                            :value="old('email', $settings['email'] ?? '')"
                                        />
                                    </div>
                                    <div class="mb-3 col-md-6">
                                        <x-label for="whatsapp" :value="__('WhatsApp Number')" />
                                        <x-input
                                            type="text"
                                            name="whatsapp"
                                            id="whatsapp"
                                            :value="old('whatsapp', $settings['whatsapp'] ?? '')"
                                        />
                                    </div>
                                    <div class="mb-3 col-md-6">
                                        <x-label for="address" :value="__('Office Address')" />
                                        <x-input
                                            type="text"
                                            name="address"
                                            id="address"
                                            :value="old('address', $settings['address'] ?? '')"
                                        />
                                    </div>
                                    <div class="mb-3 col-md-6">
                                        <x-label for="gmap" :value="__('Office Google Map')" />
                                        <x-textarea name="gmap" id="gmap">{{ old('gmap', $settings['gmap'] ?? '') }}</x-textarea>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Social Settings -->
                        <div class="tab-pane fade" id="navs-pills-justified-messages" role="tabpanel">
                            <div class="card-body">
                                <div class="row">
                                    <div class="mb-3 col-md-6">
                                        <x-label for="facebook" :value="__('Facebook')" />
                                        <x-input
                                            type="text"
                                            name="facebook"
                                            id="facebook"
                                            placeholder="Enter Facebook Link Here"
                                            :value="old('facebook', $settings['facebook'] ?? '')"
                                        />
                                    </div>
                                    <div class="mb-3 col-md-6">
                                        <x-label for="twitter" :value="__('Twitter')" />
                                        <x-input
                                            type="text"
                                            name="twitter"
                                            id="twitter"
                                            placeholder="Enter Twitter Link Here"
                                            :value="old('twitter', $settings['twitter'] ?? '')"
                                        />
                                    </div>
                                    <div class="mb-3 col-md-6">
                                        <x-label for="linkedin" :value="__('LinkedIn')" />
                                        <x-input
                                            type="text"
                                            name="linkedin"
                                            id="linkedin"
                                            placeholder="Enter LinkedIn Link Here"
                                            :value="old('linkedin', $settings['linkedin'] ?? '')"
                                        />
                                    </div>
                                    <div class="mb-3 col-md-6">
                                        <x-label for="youtube" :value="__('YouTube')" />
                                        <x-input
                                            type="text"
                                            name="youtube"
                                            id="youtube"
                                            placeholder="Enter YouTube Link Here"
                                            :value="old('youtube', $settings['youtube'] ?? '')"
                                        />
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Payment Settings -->
                        <div class="tab-pane fade" id="payment_settings" role="tabpanel">
                            <div class="card-body">
                                <div class="row">
                                    <div class="mb-3 col-md-6">
                                        <x-label for="merchant_key" :value="__('Merchant Key')" />
                                        <x-input
                                            type="text"
                                            name="merchant_key"
                                            id="merchant_key"
                                            placeholder="Enter Merchant Key"
                                            :value="old('merchant_key', $settings['merchant_key'] ?? '')"
                                        />
                                    </div>
                                    <div class="mb-3 col-md-6">
                                        <x-label for="salt" :value="__('Salt')" />
                                        <x-input
                                            type="text"
                                            name="salt"
                                            id="salt"
                                            placeholder="Enter Salt"
                                            :value="old('salt', $settings['salt'] ?? '')"
                                        />
                                    </div>
                                    <div class="mb-3 col-md-6">
                                        <x-label for="client_id" :value="__('Client ID')" />
                                        <x-input
                                            type="text"
                                            name="client_id"
                                            id="client_id"
                                            placeholder="Enter Client ID"
                                            :value="old('client_id', $settings['client_id'] ?? '')"
                                        />
                                    </div>
                                    <div class="mb-3 col-md-6">
                                        <x-label for="client_secret" :value="__('Client Secret')" />
                                        <x-input
                                            type="text"
                                            name="client_secret"
                                            id="client_secret"
                                            placeholder="Enter Client Secret"
                                            :value="old('client_secret', $settings['client_secret'] ?? '')"
                                        />
                                    </div>
                                    <div class="mb-3 col-md-12">
                                        <x-label for="action_url" :value="__('Action URL')" />
                                        <x-input
                                            type="text"
                                            name="action_url"
                                            id="action_url"
                                            :value="old('action_url', $settings['action_url'] ?? '')"
                                        />
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- SEO Settings -->
                        <div class="tab-pane fade" id="navs-pills-justified-seo" role="tabpanel">
                            <div class="card-body">
                                <div class="row">
                                    <div class="mb-3 col-md-6">
                                        <x-label for="utm_campaign" :value="__('UTM Campaign')" />
                                        <x-input
                                            type="text"
                                            name="utm_campaign"
                                            id="utm_campaign"
                                            placeholder="Enter UTM Campaign"
                                            :value="old('utm_campaign', $settings['utm_campaign'] ?? '')"
                                        />
                                    </div>
                                    <div class="mb-3 col-md-6">
                                        <x-label for="utm_source" :value="__('UTM Source')" />
                                        <x-input
                                            type="text"
                                            name="utm_source"
                                            id="utm_source"
                                            placeholder="Enter UTM Source"
                                            :value="old('utm_source', $settings['utm_source'] ?? '')"
                                        />
                                    </div>
                                    <div class="mb-3 col-md-6">
                                        <x-label for="communication_medium" :value="__('Communication Medium')" />
                                        <x-input
                                            type="text"
                                            name="communication_medium"
                                            id="communication_medium"
                                            placeholder="Enter Communication Medium"
                                            :value="old('communication_medium', $settings['communication_medium'] ?? '')"
                                        />
                                    </div>
                                    <div class="mb-3 col-md-6">
                                        <x-label for="schema" :value="__('Schema')" />
                                        <x-textarea name="schema" id="schema">{{ old('schema', $settings['schema'] ?? '') }}</x-textarea>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="card-footer pt-0">
                        <button type="submit" class="btn btn-primary me-2">Save changes</button>
                    </div>
                </div>
            </form>
        </div>
    </div>
</x-admin-layout>
