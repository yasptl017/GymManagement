<?php

namespace App\Http\Controllers\Gym;

use App\Http\Controllers\Controller;
use App\Models\MemberFeedback;
use App\Support\BranchContext;
use App\Support\EnquiryOptions;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * Members Feedback: every answer members gave, filtered, with the average rating, to follow up by message.
 */
class MemberFeedbackController extends Controller
{
    public function index(Request $request, BranchContext $context): View
    {
        $filters = $request->validate([
            'from' => ['nullable', 'date_format:Y-m-d'],
            'to' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:from'],
            'gender' => ['nullable', Rule::in(array_keys(EnquiryOptions::for('gender')))],
            'source_promotion' => ['nullable', Rule::in(array_keys(EnquiryOptions::for('source_promotion')))],
            'trainer' => ['nullable', 'integer'],
            'question_type' => ['nullable', Rule::in(array_keys(MemberFeedback::QUESTION_TYPES))],
            'question' => ['nullable', 'string', 'max:200'],
            'rating' => ['nullable', 'integer', 'between:1,5'],
        ]);
        $from = Carbon::parse($filters['from'] ?? today()->subDays(29)->toDateString())->startOfDay();
        $to = Carbon::parse($filters['to'] ?? today()->toDateString())->endOfDay();

        $query = MemberFeedback::query()
            ->whereIn('branch_id', $context->inScope()->pluck('id'))
            ->whereBetween('submitted_at', [$from, $to])
            ->when($filters['question_type'] ?? null, fn (Builder $query, string $type) => $query->where('question_type', $type))
            ->when($filters['question'] ?? null, fn (Builder $query, string $question) => $query->where('question', $question))
            ->when($filters['rating'] ?? null, fn (Builder $query, int|string $rating) => $query->where('rating', (int) $rating))
            ->when($filters['trainer'] ?? null, fn (Builder $query, int|string $trainer) => $query->where('trainer_id', (int) $trainer))
            ->when(isset($filters['gender']) || isset($filters['source_promotion']), fn (Builder $query) => $query->whereHas('member', fn (Builder $member) => $member
                ->when($filters['gender'] ?? null, fn (Builder $member, string $gender) => $member->where('gender', $gender))
                ->when($filters['source_promotion'] ?? null, fn (Builder $member, string $source) => $member->where('source_promotion', $source))));

        return view('gym.members.feedback', [
            'feedback' => (clone $query)->with(['member', 'trainer:id,name', 'branch:id,name'])
                ->latest('submitted_at')->latest('id')->paginate(25)->withQueryString(),
            'averageRating' => (clone $query)->where('question_type', 'rating')->avg('rating'),
            'ratingCount' => (clone $query)->where('question_type', 'rating')->count(),
            'questions' => MemberFeedback::query()->whereIn('branch_id', $context->inScope()->pluck('id'))->distinct()->orderBy('question')->pluck('question'),
            'trainers' => $context->trainers(),
            'filters' => [...$filters, 'from' => $from->toDateString(), 'to' => $to->toDateString()],
            'isFiltered' => array_filter($filters) !== [],
            'selectedBranch' => $context->selected(),
        ]);
    }
}
