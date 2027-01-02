<x-admin-layout>
    <x-slot:title>
        {{ $organization->name }} — {{ config('app.name', 'CRM') }}
    </x-slot:title>

    @php
        $baseDomain = config('domains.base', 'crm.local');
        $tenantUrl = 'http://'.$organization->slug.'.'.$baseDomain;
    @endphp

    <!-- Header Summary Card -->
    <div class="card mb-4">
        <div class="card-body d-flex flex-wrap justify-content-between align-items-center gap-3">
            <div class="d-flex align-items-center gap-3">
                @if ($organization->logo)
                    <img
                        src="{{ str_starts_with($organization->logo, 'http') ? $organization->logo : asset($organization->logo) }}"
                        alt="{{ $organization->name }}"
                        class="rounded object-fit-cover"
                        width="56"
                        height="56"
                    />
                @else
                    <span class="avatar avatar-lg">
                        <span class="avatar-initial rounded bg-label-primary fs-4">
                            {{ strtoupper(mb_substr($organization->name, 0, 2)) }}
                        </span>
                    </span>
                @endif
                <div>
                    <div class="d-flex align-items-center flex-wrap gap-2">
                        <h4 class="mb-0">{{ $organization->name }}</h4>
                        @if ($organization->is_active)
                            <span class="badge bg-label-success">Active</span>
                        @else
                            <span class="badge bg-label-secondary">Inactive</span>
                        @endif
                        @if ($organization->is_verified)
                            <span class="badge bg-label-primary">
                                <i class="bx bxs-badge-check me-1"></i> Verified
                            </span>
                        @endif
                    </div>
                    <div class="text-muted small mt-1">
                        UUID: <code>{{ $organization->uuid }}</code>
                        &middot;
                        Members: <strong>{{ $organization->users_count }}</strong>
                        @if ($organization->country)
                            &middot; Country: {{ $organization->country->name }} ({{ $organization->country->dial_code }})
                        @endif
                        @if ($organization->state)
                            &middot; State: {{ $organization->state->name }} ({{ $organization->state->code }})
                        @endif
                        @if ($organization->creator)
                            &middot; Created by: {{ $organization->creator->name }}
                        @endif
                    </div>
                </div>
            </div>

            <div class="d-flex flex-wrap gap-2">
                <a href="{{ $tenantUrl }}" target="_blank" rel="noopener" class="btn btn-outline-primary">
                    <i class="bx bx-link-external me-1"></i> Open Portal
                </a>
                <a href="{{ route('admin.organizations.index') }}" class="btn btn-outline-secondary">
                    <i class="bx bx-arrow-back me-1"></i> Back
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
                    <button type="submit" class="btn btn-outline-danger">
                        <i class="bx bx-trash me-1"></i> Move to Trash
                    </button>
                </form>
            </div>
        </div>
    </div>

    <form method="POST" action="{{ route('admin.organizations.update') }}" enctype="multipart/form-data">
        @csrf
        @method('PUT')
        <input type="hidden" name="uuid" value="{{ $organization->uuid }}" />

        @include('administrator::organizations._form', [
            'organization' => $organization,
            'owners' => $owners,
            'submitLabel' => 'Update Organization',
            'showOwnerTab' => true,
        ])
    </form>
</x-admin-layout>
