<?php

namespace App\Models;

use Database\Factories\MessagingAccountFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A gym's connection to a messaging or ads provider (msg91, ultramsg, facebook), or with no gym the super admin's
 * Facebook app (facebook-app). Credentials are encrypted and never sent to the browser.
 */
class MessagingAccount extends Model
{
    /** @use HasFactory<MessagingAccountFactory> */
    use HasFactory;

    /** @var list<string> */
    protected $fillable = ['settings'];

    /** @var list<string> */
    protected $hidden = ['credentials'];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['credentials' => 'encrypted:array', 'settings' => 'array', 'verified_at' => 'datetime'];
    }

    /**
     * The gym's account with a provider, or an unsaved one.
     */
    public static function for(?Gym $gym, string $provider, ?Branch $branch = null): self
    {
        $account = self::query()->where('gym_id', $gym?->id)->where('provider', $provider)->where('branch_id', $branch?->id)->first();
        if ($account) {
            return $account;
        }
        $account = new self(['settings' => []]);
        $account->gym_id = $gym?->id;
        $account->branch_id = $branch?->id;
        $account->provider = $provider;
        $account->credentials = [];

        return $account;
    }

    public function credential(string $key): ?string
    {
        $value = $this->credentials[$key] ?? null;

        return filled($value) ? (string) $value : null;
    }

    public function setting(string $key, mixed $default = null): mixed
    {
        return $this->settings[$key] ?? $default;
    }

    /**
     * The last four characters of a secret, to recognise it without showing it.
     */
    public function masked(string $key): ?string
    {
        $value = $this->credential($key);

        return $value === null ? null : '••••••••'.substr($value, -4);
    }

    /**
     * The branch whose own login set this account up; none for the gym's account.
     *
     * @return BelongsTo<Branch, $this>
     */
    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class);
    }

    /** @return BelongsTo<Gym, $this> */
    public function gym(): BelongsTo
    {
        return $this->belongsTo(Gym::class);
    }

    /**
     * The account a message to someone at the branch goes out from: the branch's own when it has one set up,
     * otherwise the gym's.
     */
    public static function sendingFor(int $gymId, string $provider, ?int $branchId): ?self
    {
        return self::query()->where('gym_id', $gymId)->where('provider', $provider)
            ->where(fn ($query) => $query->whereNull('branch_id')->when($branchId !== null, fn ($query) => $query->orWhere('branch_id', $branchId)))
            ->get()->sortByDesc(fn (self $account): bool => $account->branch_id !== null && $account->credentials)->first();
    }
}
