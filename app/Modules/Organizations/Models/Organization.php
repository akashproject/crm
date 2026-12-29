<?php

namespace App\Modules\Organizations\Models;

use App\Models\Country;
use App\Models\State;
use App\Modules\Users\Models\User;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Organization extends Model
{
    use HasFactory, HasUuids, SoftDeletes;

    protected $fillable = [
        'uuid',
        'code',
        'name',
        'slug',
        'organization_type',
        'excerpt',
        'description',
        'logo',
        'website',
        'email',
        'phone',
        'alternate_phone',
        'tax_number',
        'registration_number',
        'address_line_1',
        'address_line_2',
        'state_id',
        'city_id',
        'postal_code',
        'country_id',
        'timezone',
        'currency',
        'locale',
        'date_format',
        'status',
        'is_active',
        'is_verified',
        'verified_at',
        'created_by',
        'settings',
        'metadata',
    ];

    /**
     * @return array<int, string>
     */
    public function uniqueIds(): array
    {
        return ['uuid'];
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'state_id' => 'integer',
            'city_id' => 'integer',
            'country_id' => 'integer',
            'is_active' => 'boolean',
            'is_verified' => 'boolean',
            'verified_at' => 'datetime',
            'settings' => 'array',
            'metadata' => 'array',
        ];
    }

    public function country(): BelongsTo
    {
        return $this->belongsTo(Country::class, 'country_id');
    }

    public function state(): BelongsTo
    {
        return $this->belongsTo(State::class, 'state_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function users(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'organization_user')
            ->withPivot(['role', 'is_active'])
            ->withTimestamps();
    }
}
