<?php

namespace App\Models;

use App\Support\HelpOptions;
use Database\Factories\FaqFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * A question and answer about one module of one product, published by the super admin.
 */
#[Fillable(['product', 'module', 'question', 'answer', 'video_url', 'sort_order', 'is_active'])]
class Faq extends Model
{
    /** @use HasFactory<FaqFactory> */
    use HasFactory;

    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['sort_order' => 'integer', 'is_active' => 'boolean'];
    }

    /**
     * FAQs gyms can see, in the order the super admin set.
     */
    #[Scope]
    protected function published(Builder $query): void
    {
        $query->where('is_active', true)->orderBy('sort_order')->orderBy('id');
    }

    /**
     * The player address for the FAQ's video, if it has one.
     *
     * @return Attribute<?string, never>
     */
    protected function embedUrl(): Attribute
    {
        return Attribute::get(fn (): ?string => $this->video_url ? HelpOptions::embedUrl($this->video_url) : null);
    }
}
