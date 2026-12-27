<?php

namespace App\Http\Controllers\Gym;

use App\Http\Controllers\Controller;
use App\Mail\ClientMessageMail;
use App\Models\AppNotification;
use App\Models\Enquiry;
use App\Support\BranchContext;
use App\Support\MessageCenter;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Validation\Rule;

/**
 * Send a WhatsApp, SMS or app notification to the clients picked on a listing (or to one client).
 */
class ClientMessageController extends Controller
{
    /** @var array<string, string> */
    public const array CHANNELS = ['whatsapp' => 'WhatsApp', 'sms' => 'SMS', 'notification' => 'Notification', 'email' => 'Email'];

    public function __invoke(Request $request, BranchContext $context): RedirectResponse
    {
        $data = $request->validate([
            'channel' => ['required', Rule::in(array_keys(self::CHANNELS))],
            'enquiry_id' => ['nullable', 'integer'],
            'ids' => ['required_without:enquiry_id', 'array', 'max:500'],
            'ids.*' => ['integer'],
            'message' => ['required', 'string', 'max:'.match ($request->input('channel')) {
                'notification' => 160, 'email' => 5000, default => 1000
            }],
            'title' => ['required_if:channel,notification', 'required_if:channel,email', 'nullable', 'string', 'max:100'],
            'template_id' => ['required_if:channel,sms', 'nullable', 'string', 'max:40', 'regex:/^[A-Za-z0-9]+$/'],
        ], ['template_id.regex' => 'MSG91 template IDs have only letters and digits.', 'ids.required_without' => 'Select at least one client.']);

        $gym = $context->gymOrFail();
        $ids = array_values(array_unique(isset($data['enquiry_id']) ? [$data['enquiry_id']] : $data['ids']));
        $clients = Enquiry::query()->whereIn('branch_id', $context->branches()->pluck('id'))->whereKey($ids)->get();
        abort_unless($clients->count() === count($ids), 404);

        if ($data['channel'] === 'notification') {
            DB::transaction(function () use ($data, $clients, $gym, $request): void {
                $notification = new AppNotification(['user_group' => $clients->count() === 1 ? 'single_member' : 'selected_clients', 'title' => $data['title'], 'body' => $data['message']]);
                $notification->gym_id = $gym->id;
                $notification->branch_id = $clients->pluck('branch_id')->unique()->count() === 1 ? $clients->first()->branch_id : null;
                $notification->created_by = $request->user()->id;
                $notification->recipient_count = $clients->count();
                $notification->save();
                $notification->recipients()->attach($clients->modelKeys());
            });

            return back()->with('status', 'Notification sent to '.$clients->count().' '.str('client')->plural($clients->count()).'. They see it once they install your app.');
        }

        if ($data['channel'] === 'email') {
            $emailable = $clients->filter(fn (Enquiry $client): bool => filter_var($client->customer_email, FILTER_VALIDATE_EMAIL) !== false)->unique('customer_email');
            if ($emailable->isEmpty()) {
                return back()->withErrors(['message' => 'None of the selected clients has an email address.']);
            }
            foreach ($emailable as $client) {
                Mail::to($client->customer_email)->queue(new ClientMessageMail($data['title'], $data['message'], $client->customer_name, $gym->name));
            }

            return back()->with('status', 'Email sent to '.$emailable->count().' '.str('client')->plural($emailable->count()).'.');
        }

        if ($data['channel'] === 'whatsapp' && ! MessageCenter::whatsappConnected($gym)) {
            $client = $clients->first();
            if ($clients->count() === 1 && $client->mobile !== null) {
                return redirect()->away('https://wa.me/'.preg_replace('/\D+/', '', $client->country_code.$client->mobile).'?text='.rawurlencode(str_replace(['{name}', '{gym}'], [strtok($client->customer_name, ' '), $gym->name], $data['message'])));
            }

            return back()->withErrors(['message' => 'Link a WhatsApp number in the QR Manager to message several clients at once.']);
        }
        if ($data['channel'] === 'sms' && ! MessageCenter::smsConfigured($gym)) {
            return back()->withErrors(['message' => 'Save your MSG91 settings before sending SMS.']);
        }

        $recipients = MessageCenter::clientRecipients($clients);
        if ($recipients->isEmpty()) {
            return back()->withErrors(['message' => 'None of the selected clients has a valid mobile number.']);
        }

        if ($data['channel'] === 'sms') {
            MessageCenter::queue($gym, 'sms', 'MANUAL', $recipients, $data['message'], ['template_id' => $data['template_id'], 'variables' => []], $request->user(),
                fn (array $person): array => ['variables' => ['name' => strtok($person['name'], ' ') ?: $person['name']]]);
        } else {
            MessageCenter::queue($gym, 'whatsapp', 'MANUAL', $recipients, $data['message'], [], $request->user());
        }

        return back()->with('status', self::CHANNELS[$data['channel']].' queued for '.$recipients->count().' '.str('number')->plural($recipients->count()).'.');
    }
}
