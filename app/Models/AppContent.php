<?php
namespace App\Models;
use Database\Factories\AppContentFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
class AppContent extends Model
{
    /** @use HasFactory<AppContentFactory> */
    use HasFactory;
    /** @var list<string> */
    protected $fillable = ['name', 'is_active', 'ordering', 'data'];
    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['is_active' => 'boolean', 'ordering' => 'integer', 'data' => 'array'];
    }
    /** @return BelongsTo<Branch, $this> */
    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class);
    }
}
