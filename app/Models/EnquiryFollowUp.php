<?php

namespace App\Models;

use Database\Factories\EnquiryFollowUpFactory;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class EnquiryFollowUp extends Model
{
    /** @use HasFactory<EnquiryFollowUpFactory> */
    use HasFactory;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'type', 'assigned_to_id', 'response', 'convertibility', 'expected_date', 'expected_amount',
        'contact_type', 'next_followup_date', 'comment',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'expected_date' => 'date',
            'expected_amount' => 'decimal:2',
            'next_followup_date' => 'date',
        ];
    }

    /**
     * @return BelongsTo<Enquiry, $this>
     */
    public function enquiry(): BelongsTo
    {
        return $this->belongsTo(Enquiry::class);
    }

    /**
     * The employee responsible for this follow-up.
     *
     * @return BelongsTo<User, $this>
     */
    public function assignee(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_to_id');
    }

    /**
     * The employee who logged this follow-up.
     *
     * @return BelongsTo<User, $this>
     */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     * Follow-ups still to be done: the latest follow-up of each open, active enquiry.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function pending(Builder $query): void
    {
        $query->whereIn('id', self::query()->selectRaw('max(id)')->groupBy('enquiry_id'))
            ->whereHas('enquiry', fn (Builder $query) => $query->active()->where('status', 'open'));
    }

    /**
     * Follow-ups of enquiries in the given branches.
     *
     * @param  Builder<self>  $query
     * @param  iterable<int>  $branchIds
     */
    #[Scope]
    protected function inBranches(Builder $query, iterable $branchIds): void
    {
        $query->whereHas('enquiry', fn (Builder $query) => $query->whereIn('branch_id', $branchIds));
    }
}
