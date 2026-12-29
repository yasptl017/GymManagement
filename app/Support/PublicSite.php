<?php

namespace App\Support;

use App\Models\AppContent;
use App\Models\AppSetting;
use App\Models\Branch;
use App\Models\CenterAnnouncement;
use App\Models\FitnessCenterSetting;
use App\Models\MembershipPlan;
use App\Models\TrainerProfile;
use App\Models\User;
use Illuminate\Support\Collection;

/**
 * What a branch's public pages show: the details visitors see on the landing pages, forms and kiosk.
 * Only details meant for the public are read here, never secrets or other clients' data.
 */
class PublicSite
{
    public function __construct(public readonly Branch $branch) {}

    /**
     * The branch for a public link, or a 404 when it is switched off.
     */
    public static function for(Branch $branch): self
    {
        abort_unless($branch->is_active, 404);

        return new self($branch);
    }

    /**
     * A fitness center setting (Fitness Center > Settings), or the default when it was never saved.
     */
    public function setting(string $field, mixed $default = null): mixed
    {
        $settings = FitnessCenterSetting::query()->where('branch_id', $this->branch->id)->first()?->settings;

        return $settings['settings'][$field] ?? $default;
    }

    /**
     * The social media and video links saved in App Settings.
     *
     * @return array<string, string|null>
     */
    public function social(): array
    {
        return AppSetting::query()->where('branch_id', $this->branch->id)->first()?->settings['social'] ?? [];
    }

    /**
     * Contact details for the header and footer.
     *
     * @return array{phone: ?string, email: ?string, whatsapp: ?string, address: string, area: string, map_url: ?string}
     */
    public function contact(): array
    {
        $profile = $this->branch->profile ?? [];
        $whatsapp = preg_replace('/\D+/', '', (string) ($this->social()['whatsapp_number'] ?? $this->branch->phone));
        $address = collect([$this->branch->address, $profile['landmark'] ?? null, $this->branch->city, $profile['state'] ?? null, $profile['pincode'] ?? null])
            ->filter()->implode(', ');

        return [
            'phone' => $this->branch->phone,
            'email' => $profile['email'] ?? null,
            'whatsapp' => $whatsapp === '' ? null : (strlen($whatsapp) === 10 ? '91'.$whatsapp : $whatsapp),
            'address' => $address,
            'area' => collect([$profile['locality'] ?? null, $this->branch->city])->filter()->implode(', '),
            'map_url' => $address === '' ? null : 'https://www.google.com/maps/search/?api=1&query='.rawurlencode($this->branch->name.', '.$address),
        ];
    }

    /**
     * Opening hours by day, and the first session's times for the footer.
     *
     * @return array{days: array<string, string>, opens: ?string, closes: ?string}
     */
    public function timings(): array
    {
        $profile = $this->branch->profile ?? [];
        $sessions = collect($profile['sessions'] ?? [])->filter(fn (mixed $session): bool => is_array($session) && ! empty($session['from']) && ! empty($session['to']));
        $hours = $sessions->map(fn (array $session): string => $this->time($session['from']).' - '.$this->time($session['to']))->implode(', ');
        $workingDays = $profile['working_days'] ?? [];

        return [
            'days' => collect(FitnessCenterOptions::DAYS)->mapWithKeys(fn (string $day): array => [
                $day => in_array($day, $workingDays, true) && $hours !== '' ? $hours : 'Closed',
            ])->all(),
            'opens' => $sessions->isEmpty() ? null : $this->time($sessions->first()['from']),
            'closes' => $sessions->isEmpty() ? null : $this->time($sessions->last()['to']),
        ];
    }

    /**
     * Gallery images, or offer images with $type "offer".
     *
     * @return Collection<int, AppContent>
     */
    public function images(string $type): Collection
    {
        return AppContent::query()->where('branch_id', $this->branch->id)->where('kind', 'gallery')
            ->whereNotNull('image_path')->orderBy('ordering')->orderBy('id')->get()
            ->filter(fn (AppContent $image): bool => in_array($type, $image->data['image_types'] ?? [], true))
            ->values();
    }

    /**
     * Membership plans shown in the app, split into general and personal training.
     *
     * @return array{general: Collection<int, MembershipPlan>, personal: Collection<int, MembershipPlan>}
     */
    public function packages(): array
    {
        $plans = MembershipPlan::query()->where('gym_id', $this->branch->gym_id)->where(fn ($query) => $query->whereNull('branch_id')->orWhere('branch_id', $this->branch->id))->active()->where('show_in_app', true)
            ->orderBy('app_sequence')->orderBy('name')->get();
        [$personal, $general] = $plans->partition(fn (MembershipPlan $plan): bool => in_array(MembershipPlanOptions::PersonalTrainingCategory, $plan->categories ?? [], true));

        return ['general' => $general->values(), 'personal' => $personal->values()];
    }

    /**
     * Active trainers of this branch who are shown in the app.
     *
     * @return Collection<int, TrainerProfile>
     */
    public function trainers(): Collection
    {
        return TrainerProfile::query()->where('branch_id', $this->branch->id)->active()->where('show_in_app', true)
            ->with('user:id,name')->orderBy('first_name')->get();
    }

    /**
     * The branch's active rules or notices.
     *
     * @return Collection<int, CenterAnnouncement>
     */
    public function announcements(string $kind): Collection
    {
        return CenterAnnouncement::query()->where('branch_id', $this->branch->id)->where('kind', $kind)
            ->where('is_active', true)->latest('id')->get();
    }

    /**
     * Who a visitor can choose as their client rep: the owner and the gym's active staff.
     *
     * @return Collection<int, User>
     */
    public function employees(): Collection
    {
        $gym = $this->branch->gym;

        return collect([$gym->owner])->filter()
            ->merge($gym->staff()->whereDoesntHave('trainerProfile', fn ($query) => $query->deactivated())
                ->whereDoesntHave('staffProfile', fn ($query) => $query->whereNotNull('deactivated_at'))->orderBy('name')->get())
            ->unique('id')
            ->values();
    }

    private function time(string $time): string
    {
        return date('h:i A', strtotime($time) ?: 0);
    }
}
