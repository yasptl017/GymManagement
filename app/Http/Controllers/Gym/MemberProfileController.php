<?php

namespace App\Http\Controllers\Gym;

use App\Http\Controllers\Controller;
use App\Models\AppNotification;
use App\Models\BiometricDevice;
use App\Models\CatalogItem;
use App\Models\ClientMeasurement;
use App\Models\ComboOffer;
use App\Models\Enquiry;
use App\Models\MemberFeedback;
use App\Models\Subscription;
use App\Models\TrainerProfile;
use App\Support\BranchContext;
use App\Support\CatalogOptions;
use App\Support\MemberProfileOptions;
use App\Support\MessageCenter;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * The member profile: details, subscriptions, attendance, workout, follow ups, documents,
 * referrals, challenges and feedback, with the actions the old site offered from it.
 */
class MemberProfileController extends Controller
{
    private const string PHOTO_DISK = 'local';

    /**
     * Show the profile on the chosen tab.
     */
    public function show(Request $request, Enquiry $member, BranchContext $context): View
    {
        $context->ensureClient($member);
        $gym = $context->gymOrFail();
        $tab = array_key_exists((string) $request->query('tab'), MemberProfileOptions::TABS) ? (string) $request->query('tab') : 'information';

        $member->load(['branch', 'clientRep', 'assignedTrainer', 'creator', 'batch', 'latestSubscription']);
        $subscriptions = $member->subscriptions()->with('membershipPlan')->latest('start_date')->latest('id')->get();
        $open = $subscriptions->filter(fn (Subscription $subscription): bool => $subscription->cancelled_at === null && $subscription->archived_at === null);
        $assignment = $member->workout_assignment ?? [];
        $planIds = array_filter([$assignment['workout_plan_id'] ?? null, $assignment['diet_plan_id'] ?? null]);
        $challengeIds = CatalogItem::query()->ofKind('challenges')->where(fn ($query) => $query->whereNull('branch_id')->orWhereIn('branch_id', $gym->branches()->pluck('id')))->pluck('id');

        $attendanceFilter = $request->validate(['from' => ['nullable', 'date_format:Y-m-d'], 'to' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:from']]);
        $visits = fn () => $member->attendances()
            ->when($attendanceFilter['from'] ?? null, fn ($query, string $from) => $query->where('checked_in_at', '>=', $from))
            ->when($attendanceFilter['to'] ?? null, fn ($query, string $to) => $query->where('checked_in_at', '<', Carbon::parse($to)->addDay()));

        return view('gym.members.show', [
            'member' => $member,
            'tab' => $tab,
            'subscriptions' => $subscriptions,
            'balance' => round($open->sum(fn (Subscription $subscription): float => max(0, (float) $subscription->total_price - (float) $subscription->paid_amount)), 2),
            'openVisit' => $member->attendances()->whereDate('checked_in_at', today())->whereNull('checked_out_at')->latest('checked_in_at')->first(),
            'attendances' => $tab === 'attendance' ? $visits()->with(['branch:id,name', 'recorder:id,name'])->latest('checked_in_at')->paginate(20, pageName: 'visits')->withQueryString() : null,
            'attendanceFilter' => $attendanceFilter,
            'uniqueVisitDays' => $tab === 'attendance' ? (int) $visits()->toBase()->selectRaw('count(distinct date(checked_in_at)) as days')->value('days') : 0,
            'filteredVisitCount' => $tab === 'attendance' ? $visits()->count() : 0,
            'visitCount' => $member->attendances()->count(),
            'followUps' => $tab === 'follow-ups' ? $member->followUps()->with(['assignee', 'creator'])->latest()->latest('id')->get() : collect(),
            'documents' => $tab === 'documents' ? $member->documents()->with('uploader:id,name')->latest()->get() : collect(),
            'referrals' => $tab === 'referrals' ? Enquiry::query()->whereIn('branch_id', $gym->branches()->pluck('id'))->where('referred_member_code', $member->code)->with('latestSubscription')->latest('enquiry_date')->get() : collect(),
            'challenges' => $member->challenges()->get(),
            'teams' => CatalogItem::query()->ofKind('challenge-teams')->whereIn('parent_id', $challengeIds)->where('is_active', true)->orderBy('name')->get(),
            'availableChallenges' => CatalogItem::query()->whereKey($challengeIds)->where('is_active', true)->orderByDesc('starts_on')->get(),
            'feedback' => $tab === 'feedback' ? $member->feedback()->with('trainer:id,name')->latest('submitted_at')->get() : collect(),
            'measurements' => $tab === 'workout' ? ClientMeasurement::query()->where('enquiry_id', $member->id)->latest('measured_on')->limit(10)->get() : collect(),
            'assignedPlans' => CatalogItem::query()->whereKey($planIds)->get()->keyBy('id'),
            'workoutPlans' => $this->plans('workout-plans', $context),
            'dietPlans' => $this->plans('diet-plans', $context),
            'exerciseLibrary' => $tab === 'workout' ? $this->plans('exercises', $context)->pluck('name')->unique()->values() : collect(),
            'comboOffers' => ComboOffer::query()->where('gym_id', $gym->id)->where(fn ($query) => $query->whereNull('branch_id')->orWhere('branch_id', $member->branch_id))->whereNull('deactivated_at')->with('membershipPlans')->orderBy('name')->get(),
            'devices' => BiometricDevice::query()->where('branch_id', $member->branch_id)->get(),
            'trainers' => $context->trainers()->whereIn('id', TrainerProfile::query()->atBranches([$member->branch_id])->pluck('user_id'))->values(),
            'whatsappConnected' => MessageCenter::whatsappConnected($context->gymOrFail()),
            'selectedBranch' => $context->selected(),
        ]);
    }

    /**
     * Serve the member's photo.
     */
    public function photo(Enquiry $member, BranchContext $context): StreamedResponse
    {
        $context->ensureClient($member);
        abort_unless($member->photo_path && Storage::disk(self::PHOTO_DISK)->exists($member->photo_path), 404);

        return Storage::disk(self::PHOTO_DISK)->response($member->photo_path, headers: ['Cache-Control' => 'private, max-age=3600']);
    }

    /**
     * Set the profile picture from an upload or a webcam capture.
     */
    public function updatePhoto(Request $request, Enquiry $member, BranchContext $context): RedirectResponse
    {
        $context->ensureClient($member);
        $request->validate(['photo' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:'.MemberProfileOptions::PHOTO_MAX_KB]]);

        $old = $member->photo_path;
        $member->forceFill(['photo_path' => $request->file('photo')->store('member-photos', self::PHOTO_DISK)])->save();
        if ($old) {
            Storage::disk(self::PHOTO_DISK)->delete($old);
        }

        return back()->with('status', 'Profile picture updated.');
    }

    /**
     * Save the medical questionnaire.
     */
    public function updateMedical(Request $request, Enquiry $member, BranchContext $context): RedirectResponse
    {
        $context->ensureClient($member);
        $rules = collect(MemberProfileOptions::MEDICAL_QUESTIONS)->mapWithKeys(fn (string $label, string $key): array => ["answers.$key" => ['nullable', 'boolean']])->all();
        $data = $request->validate([...$rules, 'notes' => ['nullable', 'string', 'max:2000']]);

        $member->forceFill(['medical_history' => [
            'answers' => collect(MemberProfileOptions::MEDICAL_QUESTIONS)->map(fn (string $label, string $key): bool => (bool) ($data['answers'][$key] ?? false))->all(),
            'notes' => $data['notes'] ?? null,
        ]])->save();

        return redirect()->route('gym.members.show', $member)->with('status', 'Medical details saved.');
    }

    /**
     * Save the emergency contact.
     */
    public function updateEmergency(Request $request, Enquiry $member, BranchContext $context): RedirectResponse
    {
        $context->ensureClient($member);
        $data = $request->validate([
            'name' => ['nullable', 'string', 'max:150'],
            'mobile' => ['nullable', 'regex:/^\d{6,15}$/'],
            'email' => ['nullable', 'email', 'max:255'],
            'relation' => ['nullable', Rule::in(array_keys(MemberProfileOptions::RELATIONS))],
        ]);

        $member->forceFill(['emergency_contact' => array_filter($data, fn (mixed $value): bool => $value !== null && $value !== '')])->save();

        return redirect()->route('gym.members.show', $member)->with('status', 'Emergency contact saved.');
    }

    /**
     * Send an app notification to this member only.
     */
    public function notify(Request $request, Enquiry $member, BranchContext $context): RedirectResponse
    {
        $context->ensureClient($member);
        $data = $request->validate(['title' => ['required', 'string', 'max:100'], 'body' => ['required', 'string', 'max:160']]);

        DB::transaction(function () use ($data, $member, $context, $request): void {
            $notification = new AppNotification(['user_group' => 'single_member', 'title' => $data['title'], 'body' => $data['body']]);
            $notification->gym_id = $context->gymOrFail()->id;
            $notification->branch_id = $member->branch_id;
            $notification->created_by = $request->user()->id;
            $notification->recipient_count = 1;
            $notification->save();
            $notification->recipients()->attach($member->id);
        });

        return back()->with('status', "Notification sent to {$member->customer_name}. They see it once they install your app.");
    }

    /**
     * Send a WhatsApp message through the linked number, or open WhatsApp when none is linked.
     */
    public function whatsapp(Request $request, Enquiry $member, BranchContext $context): RedirectResponse
    {
        $context->ensureClient($member);
        $data = $request->validate(['body' => ['required', 'string', 'max:1000']]);
        abort_if($member->mobile === null, 422, 'This member has no mobile number.');

        if (! MessageCenter::whatsappConnected($context->gymOrFail())) {
            return redirect()->away('https://wa.me/'.preg_replace('/\D+/', '', $member->country_code.$member->mobile).'?text='.rawurlencode($data['body']));
        }

        MessageCenter::queue($context->gymOrFail(), 'whatsapp', 'PROFILE', collect([[
            'enquiry_id' => $member->id, 'branch_id' => $member->branch_id,
            'phone' => (string) ($member->country_code.$member->mobile), 'name' => $member->customer_name,
        ]]), $data['body'], [], $request->user());

        return back()->with('status', "WhatsApp message queued for {$member->customer_name}.");
    }

    /**
     * Assign a workout plan and a diet plan, with the body details they were chosen for.
     */
    public function assignWorkout(Request $request, Enquiry $member, BranchContext $context): RedirectResponse
    {
        $context->ensureClient($member);
        $data = $request->validate([
            'workout_plan_id' => ['nullable', 'integer', Rule::in($this->plans('workout-plans', $context)->modelKeys())],
            'diet_plan_id' => ['nullable', 'integer', Rule::in($this->plans('diet-plans', $context)->modelKeys())],
            'weight_kg' => ['nullable', 'numeric', 'between:10,400'],
            'height_cm' => ['nullable', 'numeric', 'between:50,260'],
            'goal' => ['nullable', Rule::in(array_keys(CatalogOptions::GOALS))],
            'level' => ['nullable', Rule::in(array_keys(CatalogOptions::LEVELS))],
            'days' => ['nullable', Rule::in(array_keys(CatalogOptions::DAYS))],
        ]);
        $schedule = $member->workout_assignment['schedule'] ?? [];

        $member->forceFill(['workout_assignment' => [
            ...array_filter($data, fn (mixed $value): bool => $value !== null && $value !== ''),
            'assigned_at' => now()->toDateTimeString(),
            'assigned_by' => $request->user()->id,
            ...($schedule !== [] ? ['schedule' => $schedule] : []),
        ]])->save();

        return redirect()->route('gym.members.show', [$member, 'tab' => 'workout'])->with('status', 'Workout saved.');
    }

    /**
     * Add an exercise to the member's routine for a weekday; the type and body part come from the exercise
     * library when the name matches one and they were left blank.
     */
    public function storeWorkoutExercise(Request $request, Enquiry $member, BranchContext $context): RedirectResponse
    {
        $context->ensureClient($member);
        $data = $request->validate([
            'day' => ['required', Rule::in(array_keys(MemberProfileOptions::WEEKDAYS))],
            'exercise' => ['required', 'string', 'max:150'],
            'exercise_type' => ['nullable', Rule::in(array_keys(CatalogOptions::EXERCISE_TYPES))],
            'body_part' => ['nullable', Rule::in(array_keys(CatalogOptions::BODY_PARTS))],
            'sets' => ['nullable', 'integer', 'min:1', 'max:50'],
            'reps' => ['nullable', 'string', 'max:30'],
            'time' => ['nullable', 'string', 'max:30'],
        ]);
        $assignment = $member->workout_assignment ?? [];
        $day = $assignment['schedule'][$data['day']] ?? [];
        if (count($day) >= MemberProfileOptions::MAX_EXERCISES_PER_DAY) {
            return back()->withErrors(['exercise' => 'A day can hold up to '.MemberProfileOptions::MAX_EXERCISES_PER_DAY.' exercises.']);
        }

        $library = $this->plans('exercises', $context)->first(fn (CatalogItem $item): bool => mb_strtolower($item->name) === mb_strtolower(trim($data['exercise'])));
        $day[] = [
            'id' => (string) Str::uuid(),
            'exercise' => trim($data['exercise']),
            'exercise_type' => $data['exercise_type'] ?? $library?->data['exercise_type'] ?? null,
            'body_part' => $data['body_part'] ?? $library?->data['body_part'] ?? null,
            'sets' => $data['sets'] ?? null,
            'reps' => $data['reps'] ?? null,
            'time' => $data['time'] ?? null,
        ];
        $assignment['schedule'][$data['day']] = $day;
        $member->forceFill(['workout_assignment' => $assignment])->save();

        return redirect()->route('gym.members.show', [$member, 'tab' => 'workout'])
            ->with('status', trim($data['exercise']).' added to '.MemberProfileOptions::WEEKDAYS[$data['day']].'.');
    }

    /**
     * Take an exercise off the member's routine.
     */
    public function destroyWorkoutExercise(Enquiry $member, string $exercise, BranchContext $context): RedirectResponse
    {
        $context->ensureClient($member);
        $assignment = $member->workout_assignment ?? [];
        $found = false;
        foreach ($assignment['schedule'] ?? [] as $day => $rows) {
            $kept = array_values(array_filter($rows, fn (array $row): bool => ($row['id'] ?? null) !== $exercise));
            $found = $found || count($kept) !== count($rows);
            $assignment['schedule'][$day] = $kept;
        }
        abort_unless($found, 404);
        $assignment['schedule'] = array_filter($assignment['schedule']);
        $member->forceFill(['workout_assignment' => $assignment])->save();

        return redirect()->route('gym.members.show', [$member, 'tab' => 'workout'])->with('status', 'Exercise removed.');
    }

    /**
     * Record the member's answer to a feedback question.
     */
    public function storeFeedback(Request $request, Enquiry $member, BranchContext $context): RedirectResponse
    {
        $context->ensureClient($member);
        $data = $request->validate([
            'question' => ['required', 'string', 'max:200'],
            'question_type' => ['required', Rule::in(array_keys(MemberFeedback::QUESTION_TYPES))],
            'rating' => ['required_if:question_type,rating', 'nullable', 'integer', 'between:1,5'],
            'answer' => ['required_if:question_type,text', 'nullable', 'string', 'max:2000'],
            'trainer_id' => ['nullable', 'integer', Rule::in($context->trainers()->pluck('id')->all())],
        ]);

        $feedback = new MemberFeedback([
            'question' => $data['question'], 'question_type' => $data['question_type'],
            'rating' => $data['question_type'] === 'rating' ? $data['rating'] : null,
            'answer' => $data['question_type'] === 'text' ? $data['answer'] : null,
            'submitted_at' => now(),
        ]);
        $feedback->branch_id = $member->branch_id;
        $feedback->enquiry_id = $member->id;
        $feedback->trainer_id = $data['trainer_id'] ?? null;
        $feedback->recorded_by = $request->user()->id;
        $feedback->save();

        return redirect()->route('gym.members.show', [$member, 'tab' => 'feedback'])->with('status', 'Feedback recorded.');
    }

    /**
     * Active workout or diet plans of the gym, plus the general ones.
     *
     * @return Collection<int, CatalogItem>
     */
    private function plans(string $kind, BranchContext $context): Collection
    {
        return CatalogItem::query()->ofKind($kind)->where('is_active', true)
            ->where(fn ($query) => $query->whereNull('branch_id')->orWhereIn('branch_id', $context->gymOrFail()->branches()->pluck('id')))
            ->orderBy('name')->get();
    }
}
