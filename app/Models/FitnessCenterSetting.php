<?php

namespace App\Models;

use Database\Factories\FitnessCenterSettingFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['settings', 'vendor_auth_api_key', 'smtp_password'])]
class FitnessCenterSetting extends Model
{
    /** @use HasFactory<FitnessCenterSettingFactory> */
    use HasFactory;

    /** @var list<string> */
    protected $hidden = ['vendor_auth_api_key', 'smtp_password'];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['settings' => 'array', 'vendor_auth_api_key' => 'encrypted', 'smtp_password' => 'encrypted'];
    }

    /** @return BelongsTo<Branch, $this> */
    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class);
    }
}
