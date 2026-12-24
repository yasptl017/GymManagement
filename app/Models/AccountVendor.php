<?php

namespace App\Models;

use Database\Factories\AccountVendorFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AccountVendor extends Model
{
    /** @use HasFactory<AccountVendorFactory> */
    use HasFactory;

    /** @var list<string> */
    protected $fillable = ['name', 'contact_name', 'phone_one', 'phone_two', 'gst_number', 'note', 'is_active'];

    /** @return array<string,string> */
    protected function casts(): array
    {
        return ['is_active' => 'boolean'];
    }

    /** @return BelongsTo<Branch, $this> */
    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class, 'branch_id');
    }
}
