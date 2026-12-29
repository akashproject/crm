<x-admin-layout>
    <x-slot:title>
        Organizations — {{ config('app.name', 'CRM') }}
    </x-slot:title>

    @php
        $baseDomain = config('domains.base', 'crm.local');
    @endphp

    <!-- Summary Cards -->
    <div class="row g-4 mb-4">
        <div class="col-sm-6 col-xl-3">
            <div class="card">
                <div class="card-body">
                    <div class="d-flex align-items-start justify-content-between">
                        <div class="content-left">
                            <span class="text-muted">Total Organizations</span>
                            <div class="d-flex align-items-center my-1">
                                <h4 class="mb-0 me-2">{{ $stats['total'] }}</h4>
                            </div>
                            <small class="text-muted">Registered workspaces</small>
                        </div>
                        <span class="badge bg-label-primary rounded p-2">
                            <i class="bx bx-buildings bx-sm"></i>
                        </span>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-sm-6 col-xl-3">
            <div class="card">
                <div class="card-body">
                    <div class="d-flex align-items-start justify-content-between">
                        <div class="content-left">
                            <span class="text-muted">Active</span>
                            <div class="d-flex align-items-center my-1">
                                <h4 class="mb-0 me-2 text-success">{{ $stats['active'] }}</h4>
                            </div>
                            <small class="text-muted">Live tenant subdomains</small>
                        </div>
                        <span class="badge bg-label-success rounded p-2">
                            <i class="bx bx-check-circle bx-sm"></i>
                        </span>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-sm-6 col-xl-3">
            <div class="card">
                <div class="card-body">
                    <div class="d-flex align-items-start justify-content-between">
                        <div class="content-left">
                            <span class="text-muted">Inactive</span>
                            <div class="d-flex align-items-center my-1">
                                <h4 class="mb-0 me-2 text-secondary">{{ $stats['inactive'] }}</h4>
                            </div>
                            <small class="text-muted">Disabled workspaces</small>
                        </div>
                        <span class="badge bg-label-secondary rounded p-2">
                            <i class="bx bx-pause-circle bx-sm"></i>
                        </span>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-sm-6 col-xl-3">
            <div class="card">
                <div class="card-body">
                    <div class="d-flex align-items-start justify-content-between">
                        <div class="content-left">
                            <span class="text-muted">Trash</span>
                            <div class="d-flex align-items-center my-1">
                                <h4 class="mb-0 me-2 text-danger">{{ $stats['trashed'] }}</h4>
                            </div>
                            <a href="{{ route('admin.organizations.trash') }}" class="small text-muted">
                                View deleted workspaces
                            </a>
                        </div>
                        <span class="badge bg-label-danger rounded p-2">
                            <i class="bx bx-trash bx-sm"></i>
                        </span>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Organizations Table Card -->
    <div class="card">
        <div class="card-header d-flex flex-wrap justify-content-between align-items-center gap-3">
            <div>
                <h5 class="card-title mb-1">Organizations</h5>
                <small class="text-muted">
                    {{ $organizations->total() }} {{ \Illuminate\Support\Str::plural('record', $organizations->total()) }} found
                </small>
            </div>
            <div class="d-flex flex-wrap gap-2">
                <a href="{{ route('admin.organizations.add') }}" class="btn btn-primary">
                    <i class="bx bx-plus me-1"></i>
                    <span>Add Organization</span>
                </a>
                <a href="{{ route('admin.organizations.trash') }}" class="btn btn-outline-danger">
                    <i class="bx bx-trash me-1"></i>
                    <span>Trash ({{ $stats['trashed'] }})</span>
                </a>
            </div>
        </div>

        <div class="card-body">
            <!-- Filters -->
            <form method="GET" action="{{ route('admin.organizations.index') }}" class="row g-3 align-items-center mb-4">
                <div class="col-md-5 col-lg-4">
                    <div class="input-group input-group-merge">
                        <span class="input-group-text"><i class="bx bx-search"></i></span>
                        <input
                            type="text"
                            name="search"
                            value="{{ $search }}"
                            class="form-control"
                            placeholder="Search name, slug, code, email..."
                            aria-label="Search organizations"
                        />
                    </div>
                </div>
                <div class="col-md-4 col-lg-3">
                    <select name="status" class="form-select" aria-label="Filter by status">
                        <option value="">All Statuses</option>
                        <option value="active" @selected($status === 'active')>Active</option>
                        <option value="inactive" @selected($status === 'inactive')>Inactive</option>
                        <option value="pending" @selected($status === 'pending')>Pending</option>
                        <option value="suspended" @selected($status === 'suspended')>Suspended</option>
                    </select>
                </div>
                <div class="col-md-3 col-lg-5 d-flex gap-2">
                    <button type="submit" class="btn btn-outline-primary">
                        <i class="bx bx-filter-alt me-1"></i> Filter
                    </button>
                    @if ($search !== '' || $status !== '')
                        <a href="{{ route('admin.organizations.index') }}" class="btn btn-outline-secondary">
                            Reset
                        </a>
                    @endif
                </div>
            </form>

            <!-- Table -->
            <div class="table-responsive text-nowrap">
                <table class="table table-striped align-middle">
                    <thead>
                        <tr>
                            <th>#</th>
                            <th>Organization</th>
                            <th>Code / Slug</th>
                            <th>Contact</th>
                            <th>Localization</th>
                            <th>Members</th>
                            <th>Status</th>
                            <th>Created</th>
                            <th class="text-end">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="table-border-bottom-0">
                        @forelse ($organizations as $organization)
                            @php
                                $tenantHost = $organization->slug.'.'.$baseDomain;
                                $tenantUrl = 'http://'.$tenantHost;
                            @endphp
                            <tr>
                                <td>{{ ($organizations->firstItem() ?? 1) + $loop->index }}</td>
                                <td>
                                    <div class="d-flex align-items-center gap-2">
                                        @if ($organization->logo)
                                            <img
                                                src="{{ str_starts_with($organization->logo, 'http') ? $organization->logo : asset($organization->logo) }}"
                                                alt="{{ $organization->name }}"
                                                class="rounded object-fit-cover"
                                                width="34"
                                                height="34"
                                            />
                                        @else
                                            <span class="avatar avatar-sm">
                                                <span class="avatar-initial rounded bg-label-primary">
                                                    {{ strtoupper(mb_substr($organization->name, 0, 2)) }}
                                                </span>
                                            </span>
                                        @endif
                                        <div>
                                            <div class="d-flex align-items-center gap-1">
                                                <a href="{{ route('admin.organizations.show', $organization->uuid) }}" class="fw-semibold text-body">
                                                    {{ $organization->name }}
                                                </a>
                                                @if ($organization->is_verified)
                                                    <i class="bx bxs-badge-check text-primary" title="Verified"></i>
                                                @endif
                                            </div>
                                            <small class="text-muted">
                                                {{ $organization->organization_type ? ucwords(str_replace('_', ' ', $organization->organization_type)) : 'Workspace' }}
                                            </small>
                                        </div>
                                    </div>
                                </td>
                                <td>
                                    @if ($organization->code)
                                        <span class="badge bg-label-dark me-1">{{ $organization->code }}</span>
                                    @endif
                                    <div>
                                        <code>{{ $organization->slug }}</code>
                                    </div>
                                    <small>
                                        <a href="{{ $tenantUrl }}" target="_blank" rel="noopener" class="text-muted">
                                            {{ $tenantHost }}
                                        </a>
                                    </small>
                                </td>
                                <td>
                                    <div>{{ $organization->email ?? '—' }}</div>
                                    <small class="text-muted">{{ $organization->phone ?? '—' }}</small>
                                </td>
                                <td>
                                    <div>
                                        {{ $organization->currency ?? 'USD' }} &middot; {{ $organization->locale ?? 'en' }}
                                        @if ($organization->country)
                                            &middot; {{ $organization->country->code }}
                                        @endif
                                    </div>
                                    <small class="text-muted">{{ $organization->timezone ?? 'UTC' }}</small>
                                </td>
                                <td>
                                    <span class="badge bg-label-info">{{ $organization->users_count }}</span>
                                </td>
                                <td>
                                    <div class="d-flex flex-column gap-1 align-items-start">
                                        @if ($organization->is_active)
                                            <span class="badge bg-label-success">Active</span>
                                        @else
                                            <span class="badge bg-label-secondary">Inactive</span>
                                        @endif
                                        <small class="text-muted text-capitalize">{{ $organization->status ?? 'active' }}</small>
                                    </div>
                                </td>
                                <td>{{ $organization->created_at?->format('d M, Y') ?? '—' }}</td>
                                <td class="text-end">
                                    <div class="d-inline-flex align-items-center gap-1">
                                        <a
                                            href="{{ route('admin.organizations.show', $organization->uuid) }}"
                                            class="btn btn-sm btn-icon btn-outline-primary"
                                            title="View & Edit"
                                        >
                                            <i class="bx bx-edit"></i>
                                        </a>
                                        <a
                                            href="{{ $tenantUrl }}"
                                            target="_blank"
                                            rel="noopener"
                                            class="btn btn-sm btn-icon btn-outline-secondary"
                                            title="Open tenant portal"
                                        >
                                            <i class="bx bx-link-external"></i>
                                        </a>
                                        <form
                                            method="POST"
                                            action="{{ route('admin.organizations.delete') }}"
                                            onsubmit="return confirm('Move this organization to trash?')"
                                            class="d-inline"
                                        >
                                            @csrf
                                            @method('DELETE')
                                            <input type="hidden" name="uuid" value="{{ $organization->uuid }}" />
                                            <button
                                                type="submit"
                                                class="btn btn-sm btn-icon btn-outline-danger"
                                                title="Move to trash"
                                            >
                                                <i class="bx bx-trash"></i>
                                            </button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="9" class="text-center py-5">
                                    <div class="text-muted">
                                        <i class="bx bx-buildings bx-lg mb-2 d-block"></i>
                                        <p class="mb-2">No organizations found.</p>
                                        @if ($search !== '' || $status !== '')
                                            <a href="{{ route('admin.organizations.index') }}" class="btn btn-sm btn-outline-primary">
                                                Clear filters
                                            </a>
                                        @else
                                            <a href="{{ route('admin.organizations.add') }}" class="btn btn-sm btn-primary">
                                                <i class="bx bx-plus me-1"></i> Create first organization
                                            </a>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if ($organizations->hasPages())
                <div class="mt-4 d-flex justify-content-end">
                    {{ $organizations->links('pagination::bootstrap-5') }}
                </div>
            @endif
        </div>
    </div>
</x-admin-layout>
