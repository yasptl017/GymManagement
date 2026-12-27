<?php

use App\Models\BiometricCommand;
use App\Models\BiometricDevice;
use App\Models\Branch;
use App\Models\Enquiry;
use App\Models\FitnessCenterSetting;
use App\Models\Gym;
use App\Models\MemberAttendance;
use App\Models\MembershipPlan;
use App\Models\Subscription;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->travelTo('2026-12-24 10:00:00');
    $this->gym = Gym::factory()->create();
    $this->branch = Branch::factory()->for($this->gym)->create();
    $this->device = BiometricDevice::factory()->for($this->branch)->create(['serial_number' => 'CQZ7232460001']);
    $this->member = Enquiry::factory()->for($this->branch)->create(['status' => 'converted']);
});

test('an unknown device is refused', function () {
    $this->get('/iclock/cdata?SN=UNKNOWN')->assertNotFound();
    $this->get('/iclock/cdata')->assertNotFound();
});

test('the handshake answers with the device options and records that the device was seen', function () {
    $this->device->forceFill(['last_log_stamp' => 42])->save();

    $response = $this->get('/iclock/cdata?SN=CQZ7232460001&options=all')->assertOk();

    expect($response->getContent())->toStartWith('GET OPTION FROM: CQZ7232460001')->toContain('ATTLOGStamp=42')
        ->and($this->device->fresh()->last_seen_at->toDateTimeString())->toBe('2026-12-24 10:00:00');
});

test('punch logs open and close visits, ignoring repeats, strangers and future times', function () {
    $stranger = Enquiry::factory()->create();
    $body = implode("\n", [
        "{$this->member->id}\t2026-12-24 07:00:00\t0\t1",
        "{$this->member->id}\t2026-12-24 07:01:00\t0\t1",
        "{$stranger->id}\t2026-12-24 07:05:00\t0\t1",
        "{$this->member->id}\t2026-12-24 08:15:00\t0\t1",
        "{$this->member->id}\t2026-12-24 23:00:00\t0\t1",
        'garbage',
    ]);

    $this->call('POST', '/iclock/cdata?SN=CQZ7232460001&table=ATTLOG&Stamp=9001', [], [], [], ['CONTENT_TYPE' => 'text/plain'], $body)
        ->assertOk()->assertSee('OK: 6');

    $visit = MemberAttendance::query()->sole();
    expect($visit->enquiry_id)->toBe($this->member->id)
        ->and($visit->checked_in_at->format('H:i'))->toBe('07:00')
        ->and($visit->checked_out_at->format('H:i'))->toBe('08:15')
        ->and($this->device->fresh()->last_log_stamp)->toBe(9001);
});

test('queued commands go to the device once and its replies are recorded', function () {
    $this->actingAs($this->gym->owner)->put(route('gym.members.biometric.update', $this->member), ['action' => 'add'])->assertSessionHasNoErrors();
    $command = BiometricCommand::query()->sole();

    $this->get('/iclock/getrequest?SN=CQZ7232460001')->assertOk()->assertSee("C:{$command->id}:DATA UPDATE USERINFO PIN={$this->member->id}", false);
    $this->get('/iclock/getrequest?SN=CQZ7232460001')->assertOk()->assertSeeText('OK');

    $this->call('POST', '/iclock/devicecmd?SN=CQZ7232460001', [], [], [], ['CONTENT_TYPE' => 'text/plain'], "ID={$command->id}&Return=0&CMD=DATA")->assertOk();

    expect($command->fresh()->status)->toBe('done')
        ->and($this->member->fresh()->biometric_status)->toBe('added');
});

test('a device cannot acknowledge the commands of another device', function () {
    $other = BiometricDevice::factory()->create();
    $command = BiometricCommand::factory()->create(['biometric_device_id' => $other->id, 'status' => 'sent']);

    $this->call('POST', '/iclock/devicecmd?SN=CQZ7232460001', [], [], [], ['CONTENT_TYPE' => 'text/plain'], "ID={$command->id}&Return=0")->assertOk();

    expect($command->fresh()->status)->toBe('sent');
});

test('the daily sync blocks expired members and lets renewed members back in', function () {
    $this->member->forceFill(['biometric_status' => 'added'])->save();
    $renewed = Enquiry::factory()->for($this->branch)->create(['status' => 'converted', 'biometric_status' => 'expired']);
    Subscription::factory()->for($this->branch)->for($renewed, 'member')->create(['start_date' => '2026-12-20', 'end_date' => '2027-01-19']);

    $this->artisan('app:sync-biometric-access')->expectsOutput('Blocked 1 and unblocked 1 members.')->assertSuccessful();

    expect($this->member->fresh()->biometric_status)->toBe('expired')
        ->and($renewed->fresh()->biometric_status)->toBe('added')
        ->and(BiometricCommand::query()->where('enquiry_id', $this->member->id)->value('command'))->toBe("DATA DELETE USERINFO PIN={$this->member->id}");
});

test('extended biometric settings block a balance due, a frozen subscription and personal training only plans', function () {
    $this->device->forceFill(['expiry_rule' => false])->save();
    FitnessCenterSetting::factory()->create(['branch_id' => $this->branch->id, 'settings' => ['extended-biometric-manager' => ['block_expired' => true, 'block_balance' => true, 'block_frozen' => true, 'allow_pt' => false]]]);
    $running = ['start_date' => '2026-12-01', 'end_date' => '2027-01-31'];
    $owing = Enquiry::factory()->for($this->branch)->create(['biometric_status' => 'added']);
    Subscription::factory()->for($this->branch)->for($owing, 'member')->create([...$running, 'total_price' => 2000, 'paid_amount' => 500]);
    $frozen = Enquiry::factory()->for($this->branch)->create(['biometric_status' => 'added']);
    Subscription::factory()->for($this->branch)->for($frozen, 'member')->create([...$running, 'total_price' => 2000, 'paid_amount' => 2000, 'account_data' => ['freezes' => [['from' => '2026-12-20', 'days' => 10]]]]);
    $personalTraining = Enquiry::factory()->for($this->branch)->create(['biometric_status' => 'added']);
    Subscription::factory()->for($this->branch)->for($personalTraining, 'member')->create([...$running, 'total_price' => 2000, 'paid_amount' => 2000, 'membership_plan_id' => MembershipPlan::factory()->for($this->gym)->personalTraining()->create()->id]);
    $paidUp = Enquiry::factory()->for($this->branch)->create(['biometric_status' => 'added']);
    Subscription::factory()->for($this->branch)->for($paidUp, 'member')->create([...$running, 'total_price' => 2000, 'paid_amount' => 2000]);

    $this->artisan('app:sync-biometric-access')->assertSuccessful();

    expect([$owing->fresh()->biometric_status, $frozen->fresh()->biometric_status, $personalTraining->fresh()->biometric_status, $paidUp->fresh()->biometric_status])
        ->toBe(['expired', 'expired', 'expired', 'added']);
});

test('branches that enforce nothing leave members alone', function () {
    $this->device->forceFill(['expiry_rule' => false])->save();
    $this->member->forceFill(['biometric_status' => 'added'])->save();

    $this->artisan('app:sync-biometric-access')->assertSuccessful();

    expect($this->member->fresh()->biometric_status)->toBe('added');
});

test('device operations queue device commands, reset the log stamp and unblock active members', function () {
    Subscription::factory()->create(['branch_id' => $this->branch->id, 'enquiry_id' => $this->member->id, 'start_date' => '2026-12-01', 'end_date' => '2027-01-31']);
    Enquiry::factory()->for($this->branch)->create();
    $this->device->forceFill(['last_log_stamp' => 99])->save();
    $this->actingAs($this->gym->owner);
    $operate = fn (string $operation) => $this->post(route('gym.fitness-center.devices.operate'), ['device_id' => $this->device->id, 'operation' => $operation]);

    $operate('restart')->assertSessionHas('status', 'Restart Biometric Device queued for '.$this->device->name.'.');
    $operate('reset_op_stamp')->assertRedirect();
    $operate('unblock_active')->assertSessionHas('status', '1 active member queued to be unblocked on '.$this->device->name.'.');

    expect(BiometricCommand::query()->orderBy('id')->pluck('command')->all())->toHaveCount(2)
        ->sequence(fn ($command) => $command->toBe('REBOOT'), fn ($command) => $command->toStartWith('DATA UPDATE USERINFO PIN='.$this->member->id))
        ->and($this->device->fresh()->last_log_stamp)->toBe(0);

    $this->get(route('gym.fitness-center.devices.index'))->assertSee('Perform Operations On Device')->assertSee('Restart Biometric Device');
    $this->post(route('gym.fitness-center.devices.operate'), ['device_id' => BiometricDevice::factory()->create()->id, 'operation' => 'restart'])->assertNotFound();
});
