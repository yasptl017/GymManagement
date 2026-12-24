<?php

namespace App\Models;

use Database\Factories\AccountReceiptFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AccountReceipt extends Model
{
    /** @use HasFactory<AccountReceiptFactory> */
    use HasFactory;

    /** @var list<string> */
    protected $fillable = ['paid_on', 'amount', 'payment_mode', 'note'];

    /** @return array<string,string> */
    protected function casts(): array
    {
        return ['paid_on' => 'date', 'amount' => 'decimal:2', 'voided_at' => 'datetime', 'data' => 'array'];
    }

    /** @return BelongsTo<Branch, $this> */
    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class, 'branch_id');
    }

    /** @return BelongsTo<Subscription, $this> */
    public function subscription(): BelongsTo
    {
        return $this->belongsTo(Subscription::class, 'subscription_id');
    }

    /** @return BelongsTo<User, $this> */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
