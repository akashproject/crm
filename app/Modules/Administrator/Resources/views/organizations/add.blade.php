<x-admin-layout>
    <x-slot:title>
        Add Organization — {{ config('app.name', 'CRM') }}
    </x-slot:title>

    <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
        <div>
            <h4 class="mb-1">Add Organization</h4>
            <p class="text-muted mb-0">Create a new tenant workspace and subdomain configuration.</p>
        </div>
        <a href="{{ route('admin.organizations.index') }}" class="btn btn-outline-secondary">
            <i class="bx bx-arrow-back me-1"></i> Back to Organizations
        </a>
    </div>

    <form method="POST" action="{{ route('admin.organizations.create') }}" enctype="multipart/form-data">
        @csrf
        @include('administrator::organizations._form', [
            'submitLabel' => 'Create Organization',
            'showOwnerTab' => true,
        ])
    </form>
</x-admin-layout>