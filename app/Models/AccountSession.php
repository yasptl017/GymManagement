<?php

namespace App\Models;

use Database\Factories\AccountSessionFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AccountSession extends Model
{
    /** @use HasFactory<AccountSessionFactory> */
    use HasFactory;

    /** @var list<string> */
    protected $fillable = ['recorded_at', 'attended', 'activity', 'service', 'class_name'];

    /** @return array<string,string> */
    protected function casts(): array
    {
        return ['recorded_at' => 'datetime', 'attended' => 'boolean', 'deleted_at' => 'datetime'];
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
    public function trainer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'trainer_id');
    }

    /** @return BelongsTo<User, $this> */
    public function recorder(): BelongsTo
    {
        return $this->belongsTo(User::class, 'recorded_by');
    }
}
