<?php

namespace App\Models;

use Database\Factories\AccountPayrollFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AccountPayroll extends Model
{
    /** @use HasFactory<AccountPayrollFactory> */
    use HasFactory;

    /** @var list<string> */
    protected $fillable = ['from_date', 'to_date', 'paid_on', 'calculation', 'payable'];

    /** @return array<string,string> */
    protected function casts(): array
    {
        return ['from_date' => 'date', 'to_date' => 'date', 'paid_on' => 'date', 'calculation' => 'array', 'payable' => 'decimal:2'];
    }

    /** @return BelongsTo<Branch, $this> */
    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class, 'branch_id');
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}
