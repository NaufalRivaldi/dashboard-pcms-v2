<?php

namespace App\Models;

use App\Enums\UserRole;
use App\Policies\MasterDataPolicy;
use Database\Factories\BranchFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Attributes\UsePolicy;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property string $code
 * @property string $name
 * @property int|null $region_id
 * @property int|null $sub_region_id
 * @property int|null $owner_id
 * @property string|null $latitude
 * @property string|null $longitude
 * @property bool $is_active
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable(['code', 'name', 'region_id', 'sub_region_id', 'owner_id', 'latitude', 'longitude', 'is_active'])]
#[UsePolicy(MasterDataPolicy::class)]
class Branch extends Model
{
    /** @use HasFactory<BranchFactory> */
    use HasFactory;

    /**
     * @return BelongsTo<Region, $this>
     */
    public function region(): BelongsTo
    {
        return $this->belongsTo(Region::class);
    }

    /**
     * @return BelongsTo<SubRegion, $this>
     */
    public function subRegion(): BelongsTo
    {
        return $this->belongsTo(SubRegion::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function owner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'owner_id');
    }

    /**
     * @return HasMany<User, $this>
     */
    public function users(): HasMany
    {
        return $this->hasMany(User::class);
    }

    /**
     * @return HasMany<MonthlyReport, $this>
     */
    public function reports(): HasMany
    {
        return $this->hasMany(MonthlyReport::class);
    }

    /**
     * The only place that decides which branches a user may see.
     *
     * @param  Builder<Branch>  $query
     * @return Builder<Branch>
     */
    #[Scope]
    protected function visibleTo(Builder $query, User $user): Builder
    {
        return match ($user->role) {
            UserRole::Admin, UserRole::Approver => $query,
            UserRole::Owner => $query->where('owner_id', $user->id),
            UserRole::BranchUser => $query->whereKey($user->branch_id),
        };
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'latitude' => 'decimal:7',
            'longitude' => 'decimal:7',
            'is_active' => 'boolean',
        ];
    }
}
