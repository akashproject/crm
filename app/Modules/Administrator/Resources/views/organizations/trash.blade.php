<x-admin-layout>
    <x-slot:title>
        Trashed Organizations — {{ config('app.name', 'CRM') }}
    </x-slot:title>

    <div class="card">
        <div class="card-header d-flex flex-wrap justify-content-between align-items-center gap-3">
            <div>
                <h5 class="card-title mb-1">Trashed Organizations</h5>
                <small class="text-muted">
                    {{ $organizations->total() }} {{ \Illuminate\Support\Str::plural('record', $organizations->total()) }} in trash
                </small>
            </div>
            <div class="d-flex flex-wrap gap-2">
                <a href="{{ route('admin.organizations.index') }}" class="btn btn-outline-secondary">
                    <i class="bx bx-arrow-back me-1"></i> Back to Organizations
                </a>
                @if ($organizations->total() > 0)
                    <form
                        method="POST"
                        action="{{ route('admin.organizations.restore_all') }}"
                        onsubmit="return confirm('Restore all trashed organizations?')"
                        class="d-inline"
                    >
                        @csrf
                        @method('PUT')
                        <button type="submit" class="btn btn-primary">
                            <i class="bx bx-refresh me-1"></i> Restore All
                        </button>
                    </form>
                @endif
            </div>
        </div>

        <div class="card-body">
            <form method="GET" action="{{ route('admin.organizations.trash') }}" class="row g-3 align-items-center mb-4">
                <div class="col-md-5 col-lg-4">
                    <div class="input-group input-group-merge">
                        <span class="input-group-text"><i class="bx bx-search"></i></span>
                        <input
                            type="text"
                            name="search"
                            value="{{ $search }}"
                            class="form-control"
                            placeholder="Search trashed organizations..."
                            aria-label="Search trashed organizations"
                        />
                    </div>
                </div>
                <div class="col-md-4 col-lg-5 d-flex gap-2">
                    <button type="submit" class="btn btn-outline-primary">
                        <i class="bx bx-filter-alt me-1"></i> Search
                    </button>
                    @if ($search !== '')
                        <a href="{{ route('admin.organizations.trash') }}" class="btn btn-outline-secondary">
                            Reset
                        </a>
                    @endif
                </div>
            </form>

            <div class="table-responsive text-nowrap">
                <table class="table table-striped align-middle">
                    <thead>
                        <tr>
                            <th>#</th>
                            <th>Organization</th>
                            <th>Code</th>
                            <th>Slug</th>
                            <th>Email</th>
                            <th>Members</th>
                            <th>Deleted At</th>
                            <th class="text-end">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="table-border-bottom-0">
                        @forelse ($organizations as $organization)
                            <tr>
                                <td>{{ ($organizations->firstItem() ?? 1) + $loop->index }}</td>
                                <td class="fw-semibold">{{ $organization->name }}</td>
                                <td>{{ $organization->code ?? '—' }}</td>
                                <td><code>{{ $organization->slug }}</code></td>
                                <td>{{ $organization->email ?? '—' }}</td>
                                <td>
                                    <span class="badge bg-label-info">{{ $organization->users_count }}</span>
                                </td>
                                <td>{{ $organization->deleted_at?->format('d M, Y H:i') ?? '—' }}</td>
                                <td class="text-end">
                                    <form
                                        method="POST"
                                        action="{{ route('admin.organizations.restore') }}"
                                        onsubmit="return confirm('Restore this organization?')"
                                        class="d-inline"
                                    >
                                        @csrf
                                        @method('PUT')
                                        <input type="hidden" name="uuid" value="{{ $organization->uuid }}" />
                                        <button type="submit" class="btn btn-sm btn-outline-success">
                                            <i class="bx bx-refresh me-1"></i> Restore
                                        </button>
                                    </form>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="8" class="text-center py-5 text-muted">
                                    <i class="bx bx-trash bx-lg mb-2 d-block"></i>
                                    <p class="mb-2">Trash is empty.</p>
                                    <a href="{{ route('admin.organizations.index') }}" class="btn btn-sm btn-outline-primary">
                                        Back to Organizations
                                    </a>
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
