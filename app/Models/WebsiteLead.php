<?php

namespace App\Models;

use Database\Factories\WebsiteLeadFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * A demo request sent by a gym from the public marketing website.
 */
#[Fillable(['name', 'gym_name', 'phone', 'email', 'city', 'branches', 'message', 'status', 'notes'])]
class WebsiteLead extends Model
{
    /** @use HasFactory<WebsiteLeadFactory> */
    use HasFactory;

    /** @var array<string, string> */
    public const array STATUSES = ['new' => 'New', 'contacted' => 'Contacted', 'demo_done' => 'Demo Done', 'converted' => 'Converted', 'closed' => 'Not Interested'];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['branches' => 'integer'];
    }

    /**
     * Requests nobody has acted on yet.
     *
     * @param  Builder<WebsiteLead>  $query
     */
    #[Scope]
    protected function unhandled(Builder $query): void
    {
        $query->where('status', 'new');
    }

    public function statusLabel(): string
    {
        return self::STATUSES[$this->status] ?? ucfirst($this->status);
    }
}
