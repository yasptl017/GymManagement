<?php

namespace App\Models;

use Database\Factories\AccountExpenseFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AccountExpense extends Model
{
    /** @use HasFactory<AccountExpenseFactory> */
    use HasFactory;

    /** @var list<string> */
    protected $fillable = ['title', 'category', 'expense_date', 'payment_mode', 'principal', 'tax', 'gst_number', 'note'];

    /** @return array<string,string> */
    protected function casts(): array
    {
        return ['expense_date' => 'date', 'principal' => 'decimal:2', 'tax' => 'decimal:2', 'total' => 'decimal:2'];
    }

    /** @return BelongsTo<Branch, $this> */
    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class, 'branch_id');
    }

    /** @return BelongsTo<AccountVendor, $this> */
    public function vendor(): BelongsTo
    {
        return $this->belongsTo(AccountVendor::class, 'vendor_id');
    }

    /** @return BelongsTo<User, $this> */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
