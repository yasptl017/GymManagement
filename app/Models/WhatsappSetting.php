<?php

namespace App\Models;

use App\Support\WhatsappOptions;
use Database\Factories\WhatsappSettingFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class WhatsappSetting extends Model
{
    /** @use HasFactory<WhatsappSettingFactory> */
    use HasFactory;

    /**
     * The gym is set by the relation; the connection status only by a successful verification.
     *
     * @var list<string>
     */
    protected $fillable = [
        'enabled_automations', 'salutation', 'birthday_template', 'irregular_member_template', 'enquiry_template',
        'customized_bill_template', 'suffix_bill_creation', 'suffix_before_expiry', 'suffix_after_expiry',
        'suffix_on_expiry', 'suffix_balance_due', 'suffix_paid_balance', 'phone_number_id', 'business_account_id',
        'access_token', 'api_version',
    ];

    /**
     * The access token never leaves the server.
     *
     * @var list<string>
     */
    protected $hidden = ['access_token'];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'enabled_automations' => 'array',
            'access_token' => 'encrypted',
            'verified_at' => 'datetime',
        ];
    }

    /**
     * The gym's saved settings, or unsaved defaults when it has none yet.
     */
    public static function forGym(Gym $gym): self
    {
        return $gym->whatsappSetting()->firstOrNew([], WhatsappOptions::defaults());
    }

    /**
     * Whether a switch on the settings page is on.
     */
    public function isEnabled(string $automation): bool
    {
        return in_array($automation, $this->enabled_automations ?? [], true);
    }

    /**
     * Whether the Cloud API credentials needed to send messages are saved.
     */
    public function hasCredentials(): bool
    {
        return filled($this->phone_number_id) && filled($this->access_token);
    }

    /**
     * The last four characters of the access token, to recognise it without showing it.
     */
    public function maskedAccessToken(): ?string
    {
        return filled($this->access_token) ? '••••••••'.substr($this->access_token, -4) : null;
    }

    /**
     * @return BelongsTo<Gym, $this>
     */
    public function gym(): BelongsTo
    {
        return $this->belongsTo(Gym::class);
    }
}
