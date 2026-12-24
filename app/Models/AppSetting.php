<?php
namespace App\Models;
use Database\Factories\AppSettingFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
class AppSetting extends Model
{
    /** @use HasFactory<AppSettingFactory> */
    use HasFactory;
    /** @var list<string> */
    protected $fillable = ['settings'];
    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['settings' => 'array'];
    }
    /** @return BelongsTo<Branch, $this> */
    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class);
    }
}
