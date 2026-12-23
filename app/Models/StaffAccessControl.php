<?php

namespace App\Models;

use Database\Factories\StaffAccessControlFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class StaffAccessControl extends Model
{
    /** @use HasFactory<StaffAccessControlFactory> */
    use HasFactory;

    /** @var list<string> */
    protected $fillable = ['permissions', 'menu_access'];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['permissions' => 'array', 'menu_access' => 'array'];
    }

    /** @return BelongsTo<Gym, $this> */
    public function gym(): BelongsTo
    {
        return $this->belongsTo(Gym::class);
    }

}
