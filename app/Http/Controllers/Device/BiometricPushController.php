<?php

namespace App\Http\Controllers\Device;

use App\Http\Controllers\Controller;
use App\Models\BiometricDevice;
use App\Support\BiometricSync;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

/**
 * The push (ADMS / iclock) endpoints biometric devices call. A device is known by its serial number,
 * which must first be registered in Fitness Center Biometric Manager.
 */
class BiometricPushController extends Controller
{
    /**
     * GET: the device's first contact, answered with its options. POST: uploaded logs.
     */
    public function data(Request $request): Response
    {
        $device = $this->device($request);

        if ($request->isMethod('get')) {
            return $this->text(BiometricSync::handshake($device));
        }

        if (strtoupper($request->query('table', '')) !== 'ATTLOG') {
            return $this->text('OK');
        }

        $stamp = filter_var($request->query('Stamp'), FILTER_VALIDATE_INT);
        $count = BiometricSync::recordPunches($device, $request->getContent(), $stamp === false ? null : $stamp);

        return $this->text('OK: '.$count);
    }

    /**
     * The device asks for queued commands.
     */
    public function commands(Request $request): Response
    {
        return $this->text(BiometricSync::pendingCommands($this->device($request)));
    }

    /**
     * The device reports how its commands went.
     */
    public function results(Request $request): Response
    {
        BiometricSync::acknowledge($this->device($request), $request->getContent());

        return $this->text('OK');
    }

    private function device(Request $request): BiometricDevice
    {
        $serial = trim((string) $request->query('SN', ''));
        abort_if($serial === '' || mb_strlen($serial) > 100, 404);

        $device = BiometricDevice::query()->where('serial_number', $serial)->first();
        abort_if($device === null, 404);

        $device->forceFill(['last_seen_at' => now()])->save();

        return $device;
    }

    private function text(string $body): Response
    {
        return response($body, 200, ['Content-Type' => 'text/plain']);
    }
}
