<?php

namespace App\Models;

use App\Support\HelpOptions;
use Database\Factories\TutorialVideoFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * A how-to video the super admin publishes on every gym's Tutorial Videos page.
 */
#[Fillable(['title', 'description', 'video_url', 'category', 'tags', 'sort_order', 'is_active'])]
class TutorialVideo extends Model
{
    /** @use HasFactory<TutorialVideoFactory> */
    use HasFactory;

    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['tags' => 'array', 'sort_order' => 'integer', 'is_active' => 'boolean'];
    }

    /**
     * Videos gyms can see, in the order the super admin set.
     */
    #[Scope]
    protected function published(Builder $query): void
    {
        $query->where('is_active', true)->orderBy('sort_order')->orderBy('id');
    }

    /**
     * The player address for the video's link.
     *
     * @return Attribute<?string, never>
     */
    protected function embedUrl(): Attribute
    {
        return Attribute::get(fn (): ?string => HelpOptions::embedUrl($this->video_url));
    }
}
