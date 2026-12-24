<?php

namespace App\Models;

use App\Support\StaffOptions;
use Database\Factories\StaffProfileFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class StaffProfile extends Model
{
    /** @use HasFactory<StaffProfileFactory> */
    use HasFactory;

    /** @var list<string> */
    protected $fillable = [
        'first_name', 'last_name', 'country_code', 'mobile', 'emergency_phone', 'date_of_birth', 'gender',
        'employee_type', 'designation', 'allow_discounting', 'only_his_clients', 'auto_allocate_leads',
        'working_hours', 'basic_pay', 'pay_period', 'deduct_absent', 'late_penalty',
        'street1', 'street2', 'city', 'state', 'country', 'pincode',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'date_of_birth' => 'date', 'working_hours' => 'array', 'deactivated_at' => 'datetime',
            'allow_discounting' => 'boolean', 'only_his_clients' => 'boolean', 'auto_allocate_leads' => 'boolean',
            'deduct_absent' => 'boolean', 'basic_pay' => 'decimal:2', 'late_penalty' => 'decimal:2',
        ];
    }

    /**
     * Staff accounts that can sign in.
     *
     * @param  Builder<StaffProfile>  $query
     */
    public function scopeActive(Builder $query): void
    {
        $query->whereNull('deactivated_at');
    }

    /**
     * Staff accounts that were deactivated.
     *
     * @param  Builder<StaffProfile>  $query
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
     * The staff ID shown in lists, e.g. "ST-42".
     */
    protected function code(): Attribute
    {
        return Attribute::get(fn (): string => 'ST-'.$this->user_id);
    }

    protected function phone(): Attribute
    {
        return Attribute::get(fn (): string => trim($this->country_code.' '.$this->mobile));
    }

    protected function employeeTypeLabel(): Attribute
    {
        return Attribute::get(fn (): ?string => StaffOptions::EMPLOYEE_TYPES[$this->employee_type] ?? null);
    }

    protected function designationLabel(): Attribute
    {
        return Attribute::get(fn (): ?string => StaffOptions::DESIGNATIONS[$this->designation] ?? null);
    }

    protected function address(): Attribute
    {
        return Attribute::get(fn (): string => collect([$this->street1, $this->street2, $this->city, $this->state, $this->pincode, $this->country])
            ->filter()->implode(', '));
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** @return BelongsToMany<Branch, $this> */
    public function branches(): BelongsToMany
    {
        return $this->belongsToMany(Branch::class);
    }
}
