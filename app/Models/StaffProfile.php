<?php

namespace App\Models;

use Database\Factories\StaffProfileFactory;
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

    public function isActive(): bool
    {
        return $this->deactivated_at === null;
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
