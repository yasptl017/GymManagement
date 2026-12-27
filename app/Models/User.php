<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use App\Enums\UserRole;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

/**
 * @property UserRole $role
 */
#[Fillable(['name', 'email', 'password'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    /**
     * The model's default values for attributes.
     *
     * @var array<string, string>
     */
    protected $attributes = [
        'role' => 'member',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'notifications_read_at' => 'datetime',
            'password' => 'hashed',
            'role' => UserRole::class,
        ];
    }

    /**
     * The gym this user owns (gym owners only).
     *
     * @return HasOne<Gym, $this>
     */
    public function gym(): HasOne
    {
        return $this->hasOne(Gym::class, 'owner_id');
    }

    /**
     * The gym this user works at (trainers and staff only).
     *
     * @return BelongsTo<Gym, $this>
     */
    public function employer(): BelongsTo
    {
        return $this->belongsTo(Gym::class, 'gym_id');
    }

    /**
     * The trainer's details (trainers added from the Add Trainer page only).
     *
     * @return HasOne<TrainerProfile, $this>
     */
    public function trainerProfile(): HasOne
    {
        return $this->hasOne(TrainerProfile::class);
    }

    /** @return HasOne<StaffProfile, $this> */
    public function staffProfile(): HasOne
    {
        return $this->hasOne(StaffProfile::class);
    }

    /** @return HasMany<StaffAttendance, $this> */
    public function staffAttendances(): HasMany
    {
        return $this->hasMany(StaffAttendance::class)->latest('checked_in_at');
    }

    /**
     * The trainer's check ins, newest first.
     *
     * @return HasMany<TrainerAttendance, $this>
     */
    public function attendances(): HasMany
    {
        return $this->hasMany(TrainerAttendance::class)->latest('checked_in_at');
    }

    /**
     * Membership plans the trainer is assigned to.
     *
     * @return BelongsToMany<MembershipPlan, $this>
     */
    public function trainedPlans(): BelongsToMany
    {
        return $this->belongsToMany(MembershipPlan::class, 'membership_plan_trainer', 'trainer_id', 'membership_plan_id');
    }

    /**
     * Determine whether the user has the given role.
     */
    public function hasRole(UserRole $role): bool
    {
        return $this->role === $role;
    }

    /**
     * Determine whether the user is the platform super admin.
     */
    public function isSuperAdmin(): bool
    {
        return $this->hasRole(UserRole::SuperAdmin);
    }
}
