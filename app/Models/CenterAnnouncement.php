<?php

namespace App\Models;

use Database\Factories\CenterAnnouncementFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['title', 'description', 'audience', 'event_at', 'event_type', 'is_holiday', 'send_wish', 'is_active'])]
class CenterAnnouncement extends Model
{
    /** @use HasFactory<CenterAnnouncementFactory> */
    use HasFactory;

    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['event_at' => 'datetime', 'is_holiday' => 'boolean', 'send_wish' => 'boolean', 'is_active' => 'boolean'];
    }

    /** @return BelongsTo<Branch, $this> */
    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class);
    }
}
