<?php

namespace App\Models;

use Database\Factories\AccountEventFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AccountEvent extends Model
{
    /** @use HasFactory<AccountEventFactory> */
    use HasFactory;

    /** @var list<string> */
    protected $fillable = ['occurred_on', 'data'];

    /** @return array<string,string> */
    protected function casts(): array
    {
        return ['occurred_on' => 'date', 'data' => 'array'];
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
