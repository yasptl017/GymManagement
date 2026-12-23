<?php

namespace App\Http\Controllers\Gym;

use App\Http\Controllers\Controller;
use App\Http\Requests\Gym\SaveFitnessCenterSettingRequest;
use App\Models\BiometricDevice;
use App\Models\FitnessCenterSetting;
use App\Support\BranchContext;
use App\Support\FitnessCenterOptions;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Mail\Message;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Symfony\Component\Mailer\Exception\TransportExceptionInterface;

class FitnessCenterSettingController extends Controller
{
    public function edit(Request $request, string $page, BranchContext $context): View|RedirectResponse
    {
        if ($page === 'biometric-manager') {
            return redirect()->to(route('gym.fitness-center.settings.edit', ['page' => 'settings', ...$request->only('branch_id')]).'#biometric');
        }

        $fields = FitnessCenterOptions::fields($page);
        $branch = FitnessCenterOptions::branch($request, $context);
        $record = $branch ? FitnessCenterSetting::query()->where('branch_id', $branch->id)->first() : null;
        $values = array_replace(FitnessCenterOptions::defaults($page), $record?->settings[$page] ?? []);

        return view('gym.fitness-center.settings', [
            'page' => $page, 'definition' => FitnessCenterOptions::PAGES[$page],
            'fields' => $fields, 'values' => $values, 'record' => $record,
            'branch' => $branch, 'branches' => $context->branches(),
            'devices' => $branch ? BiometricDevice::query()->where('branch_id', $branch->id)->orderBy('name')->get() : collect(),
        ]);
    }

    public function update(SaveFitnessCenterSettingRequest $request, string $page, BranchContext $context): RedirectResponse
    {
        $branch = $context->gymOrFail()->branches()->findOrFail($request->integer('branch_id'));
        DB::transaction(function () use ($branch, $page, $request): void {
            $branch->newQuery()->whereKey($branch->id)->lockForUpdate()->firstOrFail();
            $record = FitnessCenterSetting::query()->where('branch_id', $branch->id)->first() ?? new FitnessCenterSetting;
            $record->branch()->associate($branch);
            $settings = $record->settings ?? [];
            $settings[$page] = $request->settings();
            $record->settings = $settings;
            foreach (['vendor_auth_api_key', 'smtp_password'] as $secret) {
                if (array_key_exists($secret, FitnessCenterOptions::fields($page)) && $request->filled($secret)) {
                    $record->{$secret} = $request->validated($secret);
                }
            }
            $record->save();
        });

        $status = FitnessCenterOptions::PAGES[$page]['title'].' saved.';
        if ($request->input('action') === 'close') {
            return redirect()->route('gym.fitness-center.centers.index')->with('status', $status);
        }

        return redirect()->route('gym.fitness-center.settings.edit', ['page' => $page, 'branch_id' => $branch->id])->with('status', $status);
    }

    public function testEmail(Request $request, BranchContext $context): RedirectResponse
    {
        $data = $request->validate([
            'branch_id' => ['required', 'integer'],
            'test_email' => ['required', 'email', 'max:255'],
        ]);
        $branch = $context->gymOrFail()->branches()->findOrFail($data['branch_id']);
        $record = FitnessCenterSetting::query()->where('branch_id', $branch->id)->first();
        $settings = $record?->settings['email-manager'] ?? [];
        if (empty($settings['hostname']) || empty($settings['username']) || ! $record?->smtp_password) {
            throw ValidationException::withMessages(['test_email' => 'Save the SMTP hostname, sender email and password before sending a test.']);
        }

        try {
            $mailer = Mail::build([
                'transport' => 'smtp',
                'scheme' => ($settings['security'] ?? 'tls') === 'ssl' ? 'smtps' : 'smtp',
                'host' => $settings['hostname'],
                'port' => $settings['port'] ?? 587,
                'username' => $settings['username'],
                'password' => $record->smtp_password,
                'timeout' => 10,
                'require_tls' => true,
            ]);
            $mailer->raw('Your fitness center email configuration is working.', function (Message $message) use ($settings, $data): void {
                $message->from($settings['username'], $settings['sender_name'] ?? null)
                    ->to($data['test_email'])->subject('Fitness Center Email Test');
            });
        } catch (TransportExceptionInterface) {
            throw ValidationException::withMessages(['test_email' => 'The email server could not send the test. Check the saved connection settings and try again.']);
        }

        return back()->with('status', 'Test email sent.');
    }
}
