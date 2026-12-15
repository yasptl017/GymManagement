<?php

namespace App\Http\Controllers\Gym;

use App\Http\Controllers\Controller;
use App\Http\Requests\Gym\SendWhatsappTestRequest;
use App\Http\Requests\Gym\UpdateWhatsappApiRequest;
use App\Models\WhatsappSetting;
use App\Support\BranchContext;
use App\Support\WhatsappCloudApi;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Response;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class WhatsappApiController extends Controller
{
    /**
     * Show the WhatsApp Cloud API connection and setup instructions.
     */
    public function edit(BranchContext $branchContext): View
    {
        return view('gym.notifications.whatsapp-api', [
            'settings' => WhatsappSetting::forGym($branchContext->gymOrFail()),
        ]);
    }

    /**
     * Save the credentials, then check them with WhatsApp.
     */
    public function update(UpdateWhatsappApiRequest $request, BranchContext $branchContext): RedirectResponse
    {
        $settings = WhatsappSetting::forGym($branchContext->gymOrFail());
        $settings->fill($request->credentials());

        if ($settings->isDirty(['phone_number_id', 'access_token', 'api_version'])) {
            $settings->forceFill(['verified_at' => null, 'display_phone_number' => null, 'verified_name' => null]);
        }

        $settings->save();

        return $this->verifyConnection($settings, 'WhatsApp API credentials saved.');
    }

    /**
     * Check the saved credentials with WhatsApp again.
     */
    public function verify(BranchContext $branchContext): RedirectResponse
    {
        $settings = WhatsappSetting::forGym($branchContext->gymOrFail());

        if (! $settings->hasCredentials()) {
            return back()->with('whatsapp_error', 'Save your phone number ID and access token first.');
        }

        return $this->verifyConnection($settings, null);
    }

    /**
     * Send a template message to a number, to prove messages are delivered.
     */
    public function test(SendWhatsappTestRequest $request, BranchContext $branchContext): RedirectResponse
    {
        $settings = WhatsappSetting::forGym($branchContext->gymOrFail());

        if (! $settings->hasCredentials()) {
            return back()->withInput()->with('whatsapp_error', 'Save your phone number ID and access token first.');
        }

        $response = $this->call(fn (): Response => (new WhatsappCloudApi($settings))->sendTemplate(
            $request->validated('test_phone'),
            $request->validated('test_template'),
            $request->validated('test_language'),
        ));

        if (is_string($response)) {
            return back()->withInput()->with('whatsapp_error', $response);
        }

        $to = WhatsappCloudApi::normalizePhone($request->validated('test_phone'));

        return back()->withInput()->with('status', "Test message accepted by WhatsApp for +{$to}. It can take a minute to arrive.");
    }

    private function verifyConnection(WhatsappSetting $settings, ?string $savedMessage): RedirectResponse
    {
        $response = $this->call(fn (): Response => (new WhatsappCloudApi($settings))->phoneNumber());

        if (is_string($response)) {
            $redirect = redirect()->route('gym.notifications.whatsapp-api.edit')
                ->with('whatsapp_error', "Could not connect to WhatsApp: {$response}");

            return $savedMessage === null ? $redirect : $redirect->with('status', $savedMessage);
        }

        $settings->forceFill([
            'display_phone_number' => $response->json('display_phone_number'),
            'verified_name' => $response->json('verified_name'),
            'verified_at' => now(),
        ])->save();

        $connected = "Connected to WhatsApp as {$settings->verified_name} ({$settings->display_phone_number}).";

        return redirect()->route('gym.notifications.whatsapp-api.edit')
            ->with('status', trim("{$savedMessage} {$connected}"));
    }

    /**
     * Run a WhatsApp request, returning its error message when it fails.
     *
     * @param  callable(): Response  $request
     */
    private function call(callable $request): Response|string
    {
        try {
            $response = $request();
        } catch (ConnectionException) {
            return 'WhatsApp could not be reached. Check the server\'s internet connection and try again.';
        }

        return $response->successful() ? $response : WhatsappCloudApi::errorMessage($response);
    }
}
