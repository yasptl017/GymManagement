<?php

namespace App\Models;

use Database\Factories\MemberFeedbackFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A member's answer to one feedback question: a 1–5 rating or a written answer.
 */
#[Fillable(['question', 'question_type', 'rating', 'answer', 'submitted_at'])]
class MemberFeedback extends Model
{
    /** @use HasFactory<MemberFeedbackFactory> */
    use HasFactory;

    protected $table = 'member_feedback';

    /** @var array<string, string> */
    public const array QUESTION_TYPES = ['rating' => 'Rating', 'text' => 'Text'];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['submitted_at' => 'datetime', 'rating' => 'integer'];
    }

    /** @return BelongsTo<Branch, $this> */
    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class);
    }

    /** @return BelongsTo<Enquiry, $this> */
    public function member(): BelongsTo
    {
        return $this->belongsTo(Enquiry::class, 'enquiry_id');
    }

    /** @return BelongsTo<User, $this> */
    public function trainer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'trainer_id');
    }
}
