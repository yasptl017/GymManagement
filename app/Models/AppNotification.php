<?php

namespace App\Models;

use App\Support\NotificationAudience;
use Database\Factories\AppNotificationFactory;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

/**
 * A notification sent from the gym to a group of customers, kept for the members' app to show.
 */
class AppNotification extends Model
{
    /** @use HasFactory<AppNotificationFactory> */
    use HasFactory;

    /**
     * Gym, branch, sender and recipient count are set by the controller.
     *
     * @var list<string>
     */
    protected $fillable = ['user_group', 'fitness_category', 'title', 'body'];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'recipient_count' => 'integer',
        ];
    }

    /**
     * Who it went to, e.g. "All Male Members · Weight Training".
     *
     * @return Attribute<string, never>
     */
    protected function audienceLabel(): Attribute
    {
        return Attribute::get(fn (): string => collect([
            NotificationAudience::GROUPS[$this->user_group] ?? NotificationAudience::SINGLE_MEMBER_LABELS[$this->user_group] ?? $this->user_group,
            NotificationAudience::fitnessCategories()[$this->fitness_category] ?? null,
        ])->filter()->implode(' · '));
    }

    /**
     * @return BelongsTo<Gym, $this>
     */
    public function gym(): BelongsTo
    {
        return $this->belongsTo(Gym::class);
    }

    /**
     * @return BelongsTo<Branch, $this>
     */
    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function sender(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     * @return BelongsToMany<Enquiry, $this>
     */
    public function recipients(): BelongsToMany
    {
        return $this->belongsToMany(Enquiry::class, 'app_notification_recipients')->withPivot('read_at');
    }
}
