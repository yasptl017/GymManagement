<?php

namespace App\Models;

use App\Support\TrainerOptions;
use Database\Factories\TrainerProfileFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

/**
 * A trainer's details. The trainer's login (name, email, password) lives on the user.
 */
class TrainerProfile extends Model
{
    /** @use HasFactory<TrainerProfileFactory> */
    use HasFactory;

    /**
     * The user, branch, photo and active state are set by the controller.
     *
     * @var list<string>
     */
    protected $fillable = [
        'first_name', 'last_name', 'country_code', 'mobile', 'emergency_phone', 'date_of_birth', 'gender',
        'experience_years', 'client_limit', 'show_in_app', 'service_type', 'employee_type',
        'working_hours', 'categories', 'app_permissions',
        'street1', 'street2', 'city', 'state', 'country', 'pincode',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'date_of_birth' => 'date',
            'is_star' => 'boolean',
            'experience_years' => 'float',
            'client_limit' => 'integer',
            'show_in_app' => 'boolean',
            'working_hours' => 'array',
            'categories' => 'array',
            'app_permissions' => 'array',
            'deactivated_at' => 'datetime',
        ];
    }

    /**
     * Only trainers who have not been deactivated.
     *
     * @param  Builder<TrainerProfile>  $query
     */
    public function scopeActive(Builder $query): void
    {
        $query->whereNull('deactivated_at');
    }

    /**
     * Only deactivated trainers.
     *
     * @param  Builder<TrainerProfile>  $query
     */
    public function scopeDeactivated(Builder $query): void
    {
        $query->whereNotNull('deactivated_at');
    }

    public function isActive(): bool
    {
        return $this->deactivated_at === null;
    }

    /**
     * The trainer code shown to staff, e.g. "TT-42".
     *
     * @return Attribute<string, never>
     */
    protected function code(): Attribute
    {
        return Attribute::get(fn (): string => 'TT-'.$this->user_id);
    }

    /**
     * The mobile number with its country code, e.g. "+91 9876543210".
     *
     * @return Attribute<string, never>
     */
    protected function phone(): Attribute
    {
        return Attribute::get(fn (): string => trim($this->country_code.' '.$this->mobile));
    }

    /**
     * @return Attribute<string|null, never>
     */
    protected function employeeTypeLabel(): Attribute
    {
        return Attribute::get(fn (): ?string => TrainerOptions::label('employee_type', $this->employee_type));
    }

    /**
     * The address on one line, skipping empty parts.
     *
     * @return Attribute<string, never>
     */
    protected function address(): Attribute
    {
        return Attribute::get(fn (): string => collect([$this->street1, $this->street2, $this->city, $this->state, $this->pincode, $this->country])
            ->filter(fn (?string $part): bool => filled($part))
            ->implode(', '));
    }

    /**
     * Whether the trainer may use the given Coach App permission.
     */
    public function allows(string $permission): bool
    {
        return (bool) ($this->app_permissions[$permission] ?? false);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * @return BelongsTo<Branch, $this>
     */
    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class);
    }

    /**
     * The other branches the trainer was copied or imported to.
     *
     * @return BelongsToMany<Branch, $this>
     */
    public function sharedBranches(): BelongsToMany
    {
        return $this->belongsToMany(Branch::class)->withTimestamps();
    }

    /**
     * Trainers who work at any of these branches: their own branch, or one they were copied to.
     *
     * @param  Builder<TrainerProfile>  $query
     * @param  iterable<int>  $branchIds
     */
    public function scopeAtBranches(Builder $query, iterable $branchIds): void
    {
        $ids = collect($branchIds)->map(fn ($id): int => (int) $id)->all();

        $query->where(fn (Builder $scope) => $scope->whereIn('branch_id', $ids)
            ->orWhereHas('sharedBranches', fn (Builder $branches) => $branches->whereIn('branches.id', $ids)));
    }

    /**
     * Whether the trainer works at the branch, as their own or a copied one.
     */
    public function worksAt(int $branchId): bool
    {
        return $this->branch_id === $branchId || $this->sharedBranches()->whereKey($branchId)->exists();
    }
}
