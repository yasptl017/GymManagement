<?php

namespace App\Http\Controllers\Gym;

use App\Http\Controllers\Controller;
use App\Http\Requests\Gym\UpdateWhatsappSettingsRequest;
use App\Models\WhatsappSetting;
use App\Support\BranchContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class WhatsappSettingController extends Controller
{
    /**
     * Show the WhatsApp message switches and templates.
     */
    public function edit(BranchContext $branchContext): View
    {
        return view('gym.notifications.whatsapp-settings', [
            'settings' => WhatsappSetting::forGym($branchContext->gymOrFail()),
        ]);
    }

    /**
     * Save the WhatsApp message switches and templates.
     */
    public function update(UpdateWhatsappSettingsRequest $request, BranchContext $branchContext): RedirectResponse
    {
        WhatsappSetting::forGym($branchContext->gymOrFail())->fill($request->settings())->save();

        return redirect()->route('gym.notifications.whatsapp.edit')->with('status', 'WhatsApp settings saved.');
    }
}
