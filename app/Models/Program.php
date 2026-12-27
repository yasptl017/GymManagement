<?php

namespace App\Models;

use Database\Factories\ProgramFactory;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * A fixed online program held over a meeting link on its working days.
 */
class Program extends Model
{
    /** @use HasFactory<ProgramFactory> */
    use HasFactory;

    /**
     * Branch and creator are set by the controller, never from request input.
     *
     * @var list<string>
     */
    protected $fillable = [
        'name', 'meeting_link', 'working_days', 'gender', 'start_time', 'end_time', 'program_type', 'categories',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'working_days' => 'array',
            'categories' => 'array',
            'deactivated_at' => 'datetime',
        ];
    }

    /**
     * Programs that have not been deactivated.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function active(Builder $query): void
    {
        $query->whereNull('deactivated_at');
    }

    /**
     * @return BelongsTo<Branch, $this>
     */
    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class);
    }

    /**
     * @return BelongsToMany<User, $this>
     */
    public function trainers(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'program_trainer');
    }

    /**
     * @return HasMany<ProgramAttendance, $this>
     */
    public function attendances(): HasMany
    {
        return $this->hasMany(ProgramAttendance::class);
    }

    /**
     * The days the program does not run.
     *
     * @return HasMany<ProgramCancellation, $this>
     */
    public function cancellations(): HasMany
    {
        return $this->hasMany(ProgramCancellation::class);
    }
}
