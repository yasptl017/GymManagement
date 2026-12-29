<?php

namespace App\Models;

use App\Support\MembershipPlanOptions;
use Carbon\CarbonInterface;
use Database\Factories\MembershipPlanFactory;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;

class MembershipPlan extends Model
{
    /** @use HasFactory<MembershipPlanFactory> */
    use HasFactory;

    /**
     * Gym, creator and image are set explicitly by the controller, never from request input.
     *
     * @var list<string>
     */
    protected $fillable = [
        'name', 'description', 'categories', 'show_in_app', 'restrict_buy_in_app', 'allow_class_booking_in_app',
        'app_sequence', 'session_count', 'show_unlimited_sessions', 'disable_messages_and_follow_ups',
        'terms_and_conditions', 'tenure', 'tenure_unit', 'is_one_time', 'freeze_days', 'is_free_trial',
        'price', 'discounted_price', 'faqs', 'guidelines', 'dos_and_donts', 'shopping_list', 'snack_list',
        'activities', 'other_text', 'appointment_type',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'categories' => 'array',
            'tenure' => 'integer',
            'freeze_days' => 'integer',
            'session_count' => 'integer',
            'app_sequence' => 'integer',
            'show_in_app' => 'boolean',
            'restrict_buy_in_app' => 'boolean',
            'allow_class_booking_in_app' => 'boolean',
            'show_unlimited_sessions' => 'boolean',
            'disable_messages_and_follow_ups' => 'boolean',
            'is_one_time' => 'boolean',
            'is_free_trial' => 'boolean',
            'price' => 'decimal:2',
            'discounted_price' => 'decimal:2',
            'deactivated_at' => 'datetime',
        ];
    }

    /**
     * The plan code shown in the plan list, e.g. MP-000012.
     *
     * @return Attribute<string, never>
     */
    protected function code(): Attribute
    {
        return Attribute::get(fn (): string => 'MP-'.str_pad((string) $this->id, 6, '0', STR_PAD_LEFT));
    }

    /**
     * The plan id in a plan code such as "MP-000012" or "mp-12".
     */
    public static function idFromCode(string $code): ?int
    {
        return preg_match('/^MP-?0*(\d{1,18})$/i', trim($code), $matches) === 1 ? (int) $matches[1] : null;
    }

    /**
     * Plans that can still be sold.
     */
    #[Scope]
    protected function active(Builder $query): void
    {
        $query->whereNull('deactivated_at');
    }

    /**
     * What the customer pays: the discounted price when there is one.
     *
     * @return Attribute<string, never>
     */
    protected function totalPrice(): Attribute
    {
        return Attribute::get(fn (): string => $this->discounted_price ?? $this->price);
    }

    /**
     * The last day of a membership of this plan that starts on the given day.
     */
    public function endsOn(CarbonInterface $start): Carbon
    {
        $start = Carbon::instance($start)->startOfDay();

        return match ($this->tenure_unit) {
            'day' => $start->copy()->addDays(max(1, $this->tenure) - 1),
            'year' => $start->copy()->addYearsNoOverflow($this->tenure)->subDay(),
            default => $start->copy()->addMonthsNoOverflow($this->tenure)->subDay(),
        };
    }

    /**
     * The plan's length, e.g. "3 Months" or "1 Day".
     *
     * @return Attribute<string, never>
     */
    protected function tenureLabel(): Attribute
    {
        return Attribute::get(function (): string {
            $unit = MembershipPlanOptions::label('tenure_unit', $this->tenure_unit);

            return $this->tenure.' '.($this->tenure === 1 ? Str::singular($unit) : $unit);
        });
    }

    /**
     * The category labels, in the order they are offered.
     *
     * @return Attribute<list<string>, never>
     */
    protected function categoryLabels(): Attribute
    {
        return Attribute::get(fn (): array => array_values(array_intersect_key(
            MembershipPlanOptions::categories(),
            array_flip($this->categories ?? []),
        )));
    }

    /**
     * The branch this is kept for; none when every branch of the gym can use it.
     *
     * @return BelongsTo<Branch, $this>
     */
    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class);
    }

    /**
     * @return BelongsTo<Gym, $this>
     */
    public function gym(): BelongsTo
    {
        return $this->belongsTo(Gym::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     * Trainers who take the plan's personal training sessions.
     *
     * @return BelongsToMany<User, $this>
     */
    public function trainers(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'membership_plan_trainer', 'membership_plan_id', 'trainer_id');
    }

    /**
     * Times this plan has been sold.
     *
     * @return HasMany<Subscription, $this>
     */
    public function subscriptions(): HasMany
    {
        return $this->hasMany(Subscription::class);
    }
}
