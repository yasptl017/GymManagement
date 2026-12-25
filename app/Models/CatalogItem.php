<?php

namespace App\Models;

use Database\Factories\CatalogItemFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * One entry of a catalogue list (see CatalogOptions::KINDS): a workout plan, recipe, challenge, store, order and so on.
 * General exercises, which the super admin keeps for every gym, have no branch.
 */
#[Fillable(['name', 'status', 'is_active', 'is_public', 'starts_on', 'ends_on', 'amount', 'data'])]
class CatalogItem extends Model
{
    /** @use HasFactory<CatalogItemFactory> */
    use HasFactory;

    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['is_active' => 'boolean', 'is_public' => 'boolean', 'starts_on' => 'date', 'ends_on' => 'date', 'amount' => 'decimal:2', 'data' => 'array'];
    }

    /**
     * Items of one kind.
     */
    #[Scope]
    protected function ofKind(Builder $query, string $kind): void
    {
        $query->where('kind', $kind);
    }

    /** @return BelongsTo<Branch, $this> */
    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class);
    }

    /** @return BelongsTo<CatalogItem, $this> */
    public function parent(): BelongsTo
    {
        return $this->belongsTo(CatalogItem::class, 'parent_id');
    }

    /** @return BelongsTo<Enquiry, $this> */
    public function client(): BelongsTo
    {
        return $this->belongsTo(Enquiry::class, 'enquiry_id');
    }

    /** @return BelongsTo<User, $this> */
    public function trainer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    /** @return BelongsTo<User, $this> */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
