@php
    $adminUser = auth('admin')->user();
@endphp

@if ($adminUser instanceof \App\Modules\Users\Models\User && $adminUser->isSuperAdmin())
    <li class="menu-item {{ request()->routeIs('admin.dashboard') ? 'active' : '' }}">
        <a href="{{ route('admin.dashboard') }}" class="menu-link">
            <i class="menu-icon tf-icons bx bx-home-circle"></i>
            <div>Dashboard</div>
        </a>
    </li>

    @if (Route::has('admin.organizations.index'))
        <li class="menu-item {{ request()->routeIs('admin.organizations.*') ? 'active' : '' }}">
            <a href="{{ route('admin.organizations.index') }}" class="menu-link">
                <i class="menu-icon tf-icons bx bx-buildings"></i>
                <div>Organizations</div>
            </a>
        </li>
    @endif
@endif
