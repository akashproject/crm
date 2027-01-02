<?php

namespace App\Modules\Administrator\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\Country;
use App\Models\State;
use App\Modules\Administrator\Http\Requests\StoreOrganizationRequest;
use App\Modules\Administrator\Http\Requests\UpdateOrganizationRequest;
use App\Modules\Organizations\Models\Organization;
use App\Modules\Users\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\Models\Role;

class OrganizationController extends Controller
{
    public function index(Request $request): View
    {
        $search = trim((string) $request->query('search', ''));
        $status = (string) $request->query('status', '');

        $organizations = Organization::query()
            ->with('country')
            ->withCount('users')
            ->when($search !== '', function (Builder $query) use ($search): void {
                $escaped = addcslashes($search, '%_\\');
                $query->where(function (Builder $subQuery) use ($escaped): void {
                    $subQuery->where('name', 'like', "%{$escaped}%")
                        ->orWhere('slug', 'like', "%{$escaped}%")
                        ->orWhere('code', 'like', "%{$escaped}%")
                        ->orWhere('email', 'like', "%{$escaped}%");
                });
            })
            ->when(in_array($status, ['active', 'inactive', 'pending', 'suspended'], true), fn (Builder $query) => $query->where('status', $status))
            ->orderBy('name')
            ->orderBy('id')
            ->paginate(15)
            ->withQueryString();

        $total = Organization::query()->count();
        $active = Organization::query()->where('is_active', true)->count();

        $stats = [
            'total' => $total,
            'active' => $active,
            'inactive' => $total - $active,
            'trashed' => Organization::onlyTrashed()->count(),
        ];

        return view('administrator::organizations.index', [
            'organizations' => $organizations,
            'search' => $search,
            'status' => $status,
            'stats' => $stats,
        ]);
    }

    public function add(): View
    {
        return view('administrator::organizations.add', $this->formOptions());
    }

    public function show(string $uuid): View
    {
        $organization = Organization::query()
            ->withCount('users')
            ->with(['creator', 'country', 'state'])
            ->where('uuid', $uuid)
            ->firstOrFail();

        $owners = $organization->users()
            ->wherePivot('role', 'owner')
            ->with('roles')
            ->orderBy('users.name')
            ->get();

        return view('administrator::organizations.show', array_merge(
            [
                'organization' => $organization,
                'owners' => $owners,
            ],
            $this->formOptions($organization)
        ));
    }

    public function create(StoreOrganizationRequest $request): RedirectResponse
    {
        $attributes = $this->extractPersistableAttributes($request);
        $attributes['created_by'] = Auth::guard('admin')->id();
        $attributes['is_active'] = $request->boolean('is_active', true);
        $attributes['is_verified'] = $request->boolean('is_verified', false);
        $attributes['verified_at'] = $attributes['is_verified']
            ? ($attributes['verified_at'] ?? now())
            : null;

        $organization = DB::transaction(function () use ($request, $attributes): Organization {
            $organization = Organization::query()->create($attributes);
            $this->createAndAttachOwnerIfProvided($request, $organization);

            return $organization;
        });

        return redirect()
            ->route('admin.organizations.index')
            ->with('success', "Organization \"{$organization->name}\" created successfully.");
    }

    public function update(UpdateOrganizationRequest $request): RedirectResponse
    {
        $organization = Organization::query()
            ->where('uuid', $request->validated('uuid'))
            ->firstOrFail();

        $attributes = $this->extractPersistableAttributes($request, $organization);
        $attributes['is_active'] = $request->boolean('is_active', false);
        $attributes['is_verified'] = $request->boolean('is_verified', false);

        if ($attributes['is_verified']) {
            $attributes['verified_at'] = $attributes['verified_at'] ?? $organization->verified_at ?? now();
        } else {
            $attributes['verified_at'] = null;
        }

        DB::transaction(function () use ($request, $organization, $attributes): void {
            $organization->update($attributes);
            $this->createAndAttachOwnerIfProvided($request, $organization);
        });

        return redirect()
            ->route('admin.organizations.show', $organization->uuid)
            ->with('success', "Organization \"{$organization->name}\" updated successfully.");
    }

    public function delete(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'uuid' => ['required', 'uuid', 'exists:organizations,uuid'],
        ]);

        $organization = Organization::query()
            ->where('uuid', $validated['uuid'])
            ->firstOrFail();

        $organization->delete();

        return redirect()
            ->route('admin.organizations.index')
            ->with('success', "Organization \"{$organization->name}\" moved to trash.");
    }

    public function trash(Request $request): View
    {
        $search = trim((string) $request->query('search', ''));

        $organizations = Organization::onlyTrashed()
            ->withCount('users')
            ->when($search !== '', function (Builder $query) use ($search): void {
                $escaped = addcslashes($search, '%_\\');
                $query->where(function (Builder $subQuery) use ($escaped): void {
                    $subQuery->where('name', 'like', "%{$escaped}%")
                        ->orWhere('slug', 'like', "%{$escaped}%")
                        ->orWhere('code', 'like', "%{$escaped}%");
                });
            })
            ->orderByDesc('deleted_at')
            ->paginate(15)
            ->withQueryString();

        return view('administrator::organizations.trash', [
            'organizations' => $organizations,
            'search' => $search,
        ]);
    }

    public function restore(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'uuid' => ['required', 'uuid', 'exists:organizations,uuid'],
        ]);

        $organization = Organization::withTrashed()
            ->where('uuid', $validated['uuid'])
            ->firstOrFail();

        $organization->restore();

        return redirect()
            ->route('admin.organizations.trash')
            ->with('success', "Organization \"{$organization->name}\" restored successfully.");
    }

    public function restoreAll(): RedirectResponse
    {
        $restoredCount = Organization::onlyTrashed()->restore();

        return redirect()
            ->route('admin.organizations.index')
            ->with('success', $restoredCount > 0
                ? "{$restoredCount} trashed organization(s) restored."
                : 'No trashed organizations to restore.');
    }

    private function createAndAttachOwnerIfProvided(StoreOrganizationRequest $request, Organization $organization): void
    {
        if (! $request->filled('owner_email')) {
            return;
        }

        $owner = User::query()->create([
            'name' => $request->validated('owner_name'),
            'email' => $request->validated('owner_email'),
            'mobile' => $request->validated('owner_mobile'),
            'password' => $request->validated('owner_password'),
            'status' => (string) ($request->validated('owner_status') ?? '1'),
        ]);

        $role = Role::firstOrCreate([
            'name' => 'organization.owner',
            'guard_name' => $owner->guardName(),
        ]);

        $owner->assignRole($role);

        $organization->users()->attach($owner->id, [
            'role' => 'organization.owner',
            'is_active' => true,
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function extractPersistableAttributes(StoreOrganizationRequest $request, ?Organization $existing = null): array
    {
        $attributes = Arr::except($request->validated(), [
            'uuid',
            'logo_file',
            'owner_name',
            'owner_email',
            'owner_mobile',
            'owner_password',
            'owner_password_confirmation',
            'owner_status',
        ]);

        $attributes['timezone'] = $attributes['timezone'] ?? $existing?->timezone ?? 'UTC';
        $attributes['currency'] = $attributes['currency'] ?? $existing?->currency ?? 'USD';
        $attributes['locale'] = $attributes['locale'] ?? $existing?->locale ?? 'en';
        $attributes['date_format'] = $attributes['date_format'] ?? $existing?->date_format ?? 'Y-m-d';
        $attributes['status'] = $attributes['status'] ?? $existing?->status ?? 'active';

        if ($request->hasFile('logo_file')) {
            $storedPath = $request->file('logo_file')->store('organizations/logos', 'public');
            $attributes['logo'] = 'storage/'.$storedPath;
        }

        return $attributes;
    }

    /**
     * @return array<string, mixed>
     */
    private function formOptions(?Organization $organization = null): array
    {
        $countries = Country::query()
            ->orderBy('name')
            ->get(['id', 'name', 'code', 'dial_code', 'currency', 'timezone']);

        $states = State::query()
            ->where(function (Builder $query) use ($organization): void {
                $query->where('status', 'active');

                if ($organization?->state_id !== null) {
                    $query->orWhere('id', $organization->state_id);
                }
            })
            ->orderBy('name')
            ->get(['id', 'name', 'code', 'country_id', 'status']);

        $currencies = collect(['USD', 'INR', 'EUR', 'GBP', 'AED', 'AUD', 'CAD', 'SGD'])
            ->merge($countries->pluck('currency')->filter())
            ->unique()
            ->values()
            ->all();

        $timezones = DB::table('timezone')->orderBy('id')->get();
        $timezoneValues = collect(['UTC'])
            ->merge($timezones->pluck('value'))
            ->merge($countries->pluck('timezone')->filter())
            ->unique()
            ->values();

        $timezoneLabels = $timezones->pluck('name', 'value');

        return [
            'countries' => $countries,
            'states' => $states,
            'timezones' => $timezoneValues->map(fn (string $value) => (object) [
                'value' => $value,
                'name' => $timezoneLabels[$value] ?? $value,
            ]),
            'organizationTypes' => [
                'company' => 'Company',
                'academy' => 'Academy / Institute',
                'agency' => 'Agency',
                'enterprise' => 'Enterprise',
                'startup' => 'Startup',
                'non_profit' => 'Non-Profit',
            ],
            'statuses' => [
                'active' => 'Active',
                'inactive' => 'Inactive',
                'pending' => 'Pending',
                'suspended' => 'Suspended',
            ],
            'currencies' => $currencies,
            'locales' => [
                'en' => 'English (en)',
                'en_IN' => 'English India (en_IN)',
                'hi' => 'Hindi (hi)',
                'es' => 'Spanish (es)',
                'fr' => 'French (fr)',
            ],
            'dateFormats' => ['Y-m-d', 'd-m-Y', 'd/m/Y', 'm/d/Y', 'd M, Y'],
        ];
    }
}
