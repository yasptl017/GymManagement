<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

/**
 * One section of the public marketing website, as edited by the super admin.
 * Sections without a row fall back to the defaults in App\Support\WebsiteContent.
 */
#[Fillable(['key', 'is_visible', 'sort_order', 'content'])]
class WebsiteSection extends Model
{
    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['is_visible' => 'boolean', 'sort_order' => 'integer', 'content' => 'array'];
    }
}
