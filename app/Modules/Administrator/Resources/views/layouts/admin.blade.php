<!DOCTYPE html>
<html
    lang="{{ str_replace('_', '-', app()->getLocale()) }}"
    class="light-style layout-menu-fixed"
    dir="ltr"
    data-theme="theme-default"
    data-assets-path="{{ asset('assets/administrator') }}/"
    data-template="vertical-menu-template-free"
>
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0, user-scalable=no, minimum-scale=1.0, maximum-scale=1.0">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        <title>{{ $title ?? config('app.name', 'CRM') }}</title>

        <link rel="icon" type="image/x-icon" href="{{ asset('assets/administrator/img/favicon/favicon.ico') }}" />

        <!-- Fonts -->
        <link rel="preconnect" href="https://fonts.googleapis.com" />
        <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
        <link
            href="https://fonts.googleapis.com/css2?family=Public+Sans:ital,wght@0,300;0,400;0,500;0,600;0,700;1,300;1,400;1,500;1,600;1,700&display=swap"
            rel="stylesheet"
        />

        <!-- Icons -->
        <link rel="stylesheet" href="{{ asset('assets/administrator/vendor/fonts/boxicons.css') }}" />

        <!-- Core CSS -->
        <link rel="stylesheet" href="{{ asset('assets/administrator/vendor/css/core.css') }}" class="template-customizer-core-css" />
        <link rel="stylesheet" href="{{ asset('assets/administrator/vendor/css/theme-default.css') }}" class="template-customizer-theme-css" />
        <link rel="stylesheet" href="{{ asset('assets/administrator/css/demo.css') }}" />
        <link rel="stylesheet" href="{{ asset('assets/administrator/css/own.css') }}" />
        <link rel="stylesheet" href="{{ asset('assets/administrator/css/style.css') }}" />

        <!-- Vendors CSS -->
        <link rel="stylesheet" href="{{ asset('assets/administrator/vendor/libs/perfect-scrollbar/perfect-scrollbar.css') }}" />
        <link rel="stylesheet" href="{{ asset('assets/administrator/vendor/libs/datatables-bs5/datatables.bootstrap5.css') }}" />
        <link rel="stylesheet" href="{{ asset('assets/administrator/vendor/libs/datatables-bs5/responsive.bootstrap5.css') }}" />
        <link rel="stylesheet" href="{{ asset('assets/administrator/vendor/libs/apex-charts/apex-charts.css') }}" />

        <!-- Page CSS -->
        <link rel="stylesheet" href="{{ asset('assets/administrator/vendor/css/pages/page-auth.css') }}" />

        <!-- Helpers -->
        <script src="{{ asset('assets/administrator/vendor/js/helpers.js') }}"></script>
        <script src="{{ asset('assets/administrator/js/config.js') }}"></script>

        @yield('style')
        @stack('styles')
    </head>

    <body>
        @php
            $authenticatedAdmin = auth('admin')->user();
            $isAuthenticatedAdmin = $authenticatedAdmin instanceof \App\Modules\Users\Models\User
                && $authenticatedAdmin->isActive()
                && $authenticatedAdmin->isSuperAdmin();
        @endphp

        @if ($isAuthenticatedAdmin)
            <!-- Layout wrapper -->
            <div class="layout-wrapper layout-content-navbar">
                <div class="layout-container">
                    @include('administrator::includes.sidebar')

                    <!-- Layout page -->
                    <div class="layout-page">
                        @include('administrator::includes.navbar')

                        <!-- Content wrapper -->
                        <div class="content-wrapper">
                            <div class="container-xxl flex-grow-1 container-p-y">
                                @include('administrator::includes.breadcrumbs')
                                @include('administrator::includes.message')

                                {{ $slot }}
                            </div>

                            @include('administrator::includes.footer')

                            <div class="content-backdrop fade"></div>
                        </div>
                        <!-- / Content wrapper -->
                    </div>
                    <!-- / Layout page -->
                </div>

                <!-- Overlay -->
                <div class="layout-overlay layout-menu-toggle"></div>
            </div>
            <!-- / Layout wrapper -->
        @else
            <div class="container-xxl">
                {{ $slot }}
            </div>
        @endif

        <script>
            let globalUrl = "{{ rtrim(config('app.url'), '/') }}/";
        </script>

        <!-- Core JS -->
        <script src="{{ asset('assets/administrator/vendor/libs/jquery/jquery.js') }}"></script>
        <script src="{{ asset('assets/administrator/vendor/libs/popper/popper.js') }}"></script>
        <script src="{{ asset('assets/administrator/vendor/js/bootstrap.js') }}"></script>
        <script src="{{ asset('assets/administrator/vendor/libs/perfect-scrollbar/perfect-scrollbar.js') }}"></script>
        <script src="{{ asset('assets/administrator/vendor/js/menu.js') }}"></script>

        @if ($isAuthenticatedAdmin)
            <script src="{{ asset('assets/administrator/vendor/libs/datatables-bs5/datatables-bootstrap5.js') }}"></script>
            <script src="{{ asset('assets/administrator/vendor/libs/apex-charts/apexcharts.js') }}"></script>
        @endif

        <script>
            if (window.jQuery && typeof jQuery.fn.magnificPopup !== 'function') {
                jQuery.fn.magnificPopup = function () {
                    return this;
                };
            }
        </script>

        <!-- Main JS -->
        <script src="{{ asset('assets/administrator/js/main.js') }}"></script>
        <script src="{{ asset('assets/administrator/js/own.js') }}"></script>

        @if ($isAuthenticatedAdmin)
            <script src="{{ asset('assets/administrator/js/dashboards-analytics.js') }}"></script>
            <script>
                if (window.jQuery && typeof jQuery.fn.DataTable === 'function' && document.querySelector('#zero_config')) {
                    jQuery('#zero_config').DataTable({
                        pageLength: 50
                    });
                }
            </script>
        @endif

        @yield('script')
        @stack('scripts')
    </body>
</html>
