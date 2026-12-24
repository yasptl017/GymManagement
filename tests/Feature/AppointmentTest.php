<?php

use App\Enums\UserRole;
use App\Models\Appointment;
use App\Models\Branch;
use App\Models\Enquiry;
use App\Models\Gym;
use App\Models\User;
use App\Support\BranchContext;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;

uses(RefreshDatabase::class);

beforeEach(function () {
    Carbon::setTestNow('2026-12-15 09:00');

    $this->gym = Gym::factory()->create();
    $this->owner = $this->gym->owner;
    $this->branch = Branch::factory()->for($this->gym)->create(['name' => 'Satellite']);
    $this->trainer = User::factory()->role(UserRole::Trainer)->for($this->gym, 'employer')->create(['name' => 'Prince Yogi']);
});

/**
 * @param  array<string, mixed>  $overrides
 * @return array<string, mixed>
 */
function appointmentForm(array $overrides = []): array
{
    return [
        'branch_id' => test()->branch->id,
        'status' => 'open',
        'purpose' => 'pt_session',
        'comments' => 'Upper body workout.',
        'appointment_date' => '2026-12-18',
        'start_time' => '10:00',
        'end_time' => '11:00',
        'customer_code' => 'm-01101',
        'handled_by_id' => test()->trainer->id,
        'room_no' => '2',
        'notify_client' => '0',
        ...$overrides,
    ];
}

function appointmentOn(string $date, array $attributes = []): Appointment
{
    return Appointment::factory()->for(test()->branch)->create(['appointment_date' => $date, ...$attributes]);
}

test('the batches and classes menu links to appointments as Daily Booking Appointment', function () {
    $this->actingAs($this->owner)
        ->get(route('gym.dashboard'))
        ->assertSeeInOrder(['Batches &amp; Classes', 'Other Options', 'Daily Booking Appointment'], false)
        ->assertSee(route('gym.appointments.index'));
});

test('the calendar shows the month with filters and views, and no popup', function () {
    $this->actingAs($this->owner)
        ->get(route('gym.appointments.index'))
        ->assertOk()
        ->assertSee('Schedule Appointments')
        ->assertSeeInOrder(['All Staff', 'Owner &amp; Staff', $this->owner->name, 'Trainers', 'Prince Yogi'], false)
        ->assertSeeInOrder(['All Purpose', 'Meeting', 'Tour (Gym Floor Tour)', 'All Status', 'Open', 'No Action', 'Attended', 'No Show', 'Cancelled'])
        ->assertSeeInOrder(['Date range', 'Submit', 'today', 'December 2026', 'month', 'week', 'day', 'list'])
        ->assertSeeInOrder(['Sun', 'Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat'])
        ->assertSee('Sunday, 29 November 2026')
        ->assertSee('Saturday, 9 January 2027')
        ->assertDontSee('appointment-dialog');
});

test('clicking a day opens the schedule popup for that day', function () {
    $this->actingAs($this->owner)
        ->get(route('gym.appointments.index', ['day' => '2026-12-18']))
        ->assertOk()
        ->assertSee('id="appointment-dialog" data-open-on-load', false)
        ->assertSee('Friday, 18 December 2026 · 0 appointments')
        ->assertSeeInOrder(['Schedule Appointment', 'Status', 'Open', 'No Action', 'Attended', 'No Show', 'Cancelled'])
        ->assertSeeInOrder(['Purpose', 'Meeting', 'PT Session', 'Tour (Gym Floor Tour)', 'Comments', 'Appointment Date', 'Start Time', 'End Time', 'Customer Code', 'Lookup member code', 'Lookup enquiry code'])
        ->assertSeeInOrder(['Appointment With', 'Room No.', 'Notify To Client'])
        ->assertSee('value="2026-12-18"', false);
});

test('days with appointments are highlighted with their events', function () {
    appointmentOn('2026-12-18', ['start_time' => '07:30', 'end_time' => '08:00', 'customer_code' => 'M-01101']);
    appointmentOn('2026-12-18', ['start_time' => '18:00', 'end_time' => '19:00', 'customer_code' => 'M-01102']);
    appointmentOn('2027-01-15', ['customer_code' => 'M-09999']);

    $this->actingAs($this->owner)
        ->get(route('gym.appointments.index'))
        ->assertSee('Friday, 18 December 2026, 2 appointments')
        ->assertSeeInOrder(['07:30 AM', 'M-01101', '06:00 PM', 'M-01102'])
        ->assertDontSee('M-09999');
});

test('the day popup lists that day\'s appointments with edit and delete', function () {
    $appointment = appointmentOn('2026-12-18', ['handled_by_id' => $this->trainer->id, 'room_no' => '3', 'purpose' => 'diet_consultation']);
    appointmentOn('2026-12-19', ['customer_code' => 'M-07777']);

    $response = $this->actingAs($this->owner)
        ->get(route('gym.appointments.index', ['day' => '2026-12-18']))
        ->assertOk()
        ->assertSee('Friday, 18 December 2026 · 1 appointment')
        ->assertSeeInOrder(['10:00 AM – 11:00 AM', 'Diet Consultation · M-01101', 'With Prince Yogi · Room 3', 'Open'])
        ->assertSee(route('gym.appointments.index', ['edit' => $appointment->id]))
        ->assertSee(route('gym.appointments.destroy', $appointment))
        ->assertSee('value="2026-12-18"', false);

    expect(substr_count($response->getContent(), 'aria-label="Edit appointment at'))->toBe(1);
});

test('an appointment is scheduled', function () {
    $enquiry = Enquiry::factory()->for($this->branch)->create(['customer_first_name' => 'Asha', 'customer_last_name' => 'Patel']);

    $this->actingAs($this->owner)
        ->post(route('gym.appointments.store'), appointmentForm(['customer_code' => 'enq-'.str_pad((string) $enquiry->id, 6, '0', STR_PAD_LEFT), 'notify_client' => '1']))
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('gym.appointments.index', ['date' => '2026-12-18']))
        ->assertSessionHas('status', 'Appointment scheduled for 18 Dec 2026, 10:00 AM – 11:00 AM.');

    $appointment = Appointment::sole();

    expect($appointment)
        ->branch_id->toBe($this->branch->id)
        ->enquiry_id->toBe($enquiry->id)
        ->created_by->toBe($this->owner->id)
        ->handled_by_id->toBe($this->trainer->id)
        ->customer_code->toBe('ENQ-'.str_pad((string) $enquiry->id, 6, '0', STR_PAD_LEFT))
        ->notify_client->toBeTrue()
        ->customer_label->toBe($enquiry->customer_name);
    expect($appointment->appointment_date->toDateString())->toBe('2026-12-18');
});

test('the edit link fills the form with the appointment', function () {
    $appointment = appointmentOn('2026-12-20', ['comments' => 'Bring a towel.', 'start_time' => '17:15', 'end_time' => '18:00', 'handled_by_id' => $this->trainer->id, 'status' => 'attended']);

    $this->actingAs($this->owner)
        ->get(route('gym.appointments.index', ['edit' => $appointment->id]))
        ->assertOk()
        ->assertSee('data-open-on-load', false)
        ->assertSee('Sunday, 20 December 2026')
        ->assertSee('Edit Appointment')
        ->assertSee(route('gym.appointments.update', $appointment))
        ->assertSee('Bring a towel.')
        ->assertSee('value="17:15"', false)
        ->assertSee('value="18:00"', false)
        ->assertSee('<option value="attended" selected>', false)
        ->assertSee('<option value="'.$this->trainer->id.'" selected>', false)
        ->assertSee('Save changes');
});

test('an appointment is updated', function () {
    $appointment = appointmentOn('2026-12-18');

    $this->actingAs($this->owner)
        ->put(route('gym.appointments.update', $appointment), appointmentForm(['status' => 'cancelled', 'appointment_date' => '2026-12-22', 'start_time' => '15:00', 'end_time' => '15:30']))
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('gym.appointments.index', ['date' => '2026-12-22']))
        ->assertSessionHas('status', 'Appointment updated.');

    expect($appointment->fresh())
        ->status->toBe('cancelled')
        ->time_range->toBe('03:00 PM – 03:30 PM');
    expect($appointment->fresh()->appointment_date->toDateString())->toBe('2026-12-22');
});

test('an appointment is deleted', function () {
    $appointment = appointmentOn('2026-12-18');

    $this->actingAs($this->owner)
        ->delete(route('gym.appointments.destroy', $appointment))
        ->assertRedirect(route('gym.appointments.index', ['date' => '2026-12-18']))
        ->assertSessionHas('status', 'Appointment deleted.');

    expect(Appointment::count())->toBe(0);
});

test('invalid appointments are rejected', function (array $overrides, string $field) {
    $this->actingAs($this->owner)
        ->post(route('gym.appointments.store'), appointmentForm($overrides))
        ->assertSessionHasErrors($field);

    expect(Appointment::count())->toBe(0);
})->with([
    'missing comments' => [['comments' => ''], 'comments'],
    'unknown status' => [['status' => 'confirmed'], 'status'],
    'unknown purpose' => [['purpose' => 'yoga'], 'purpose'],
    'bad date' => [['appointment_date' => '18/12/2026'], 'appointment_date'],
    'end before start' => [['start_time' => '11:00', 'end_time' => '10:30'], 'end_time'],
    'missing customer code' => [['customer_code' => ''], 'customer_code'],
    'code with symbols' => [['customer_code' => 'M#01'], 'customer_code'],
    'unknown enquiry code' => [['customer_code' => 'ENQ-999999'], 'customer_code'],
    'someone outside the team' => [['handled_by_id' => 999999], 'handled_by_id'],
    'missing appointment with' => [['handled_by_id' => ''], 'handled_by_id'],
    'another gym branch' => [['branch_id' => 999999], 'branch_id'],
]);

test('an enquiry from another gym cannot be booked by code', function () {
    $otherEnquiry = Enquiry::factory()->create();

    $this->actingAs($this->owner)
        ->post(route('gym.appointments.store'), appointmentForm(['customer_code' => 'ENQ-'.$otherEnquiry->id]))
        ->assertSessionHasErrors(['customer_code' => 'No enquiry has this code. Use Lookup enquiry code to find it.']);
});

test('the calendar only shows appointments at the selected branch', function () {
    $otherBranch = Branch::factory()->for($this->gym)->create(['name' => 'Vesu']);
    appointmentOn('2026-12-18', ['customer_code' => 'M-SAT01']);
    Appointment::factory()->for($otherBranch)->create(['appointment_date' => '2026-12-18', 'customer_code' => 'M-VES01']);

    $this->actingAs($this->owner)
        ->withSession([BranchContext::SESSION_KEY => $otherBranch->id])
        ->get(route('gym.appointments.index', ['view' => 'list']))
        ->assertSee('M-VES01')
        ->assertDontSee('M-SAT01');
});

test('appointments of another gym cannot be seen, edited or deleted', function () {
    $foreign = Appointment::factory()->create(['appointment_date' => '2026-12-18', 'customer_code' => 'M-FOREIGN']);

    $this->actingAs($this->owner)->get(route('gym.appointments.index', ['day' => '2026-12-18']))->assertDontSee('M-FOREIGN');
    $this->actingAs($this->owner)->get(route('gym.appointments.index', ['edit' => $foreign->id]))->assertNotFound();
    $this->actingAs($this->owner)->put(route('gym.appointments.update', $foreign), appointmentForm())->assertNotFound();
    $this->actingAs($this->owner)->delete(route('gym.appointments.destroy', $foreign))->assertNotFound();

    expect($foreign->fresh())->not->toBeNull();
});

test('malformed dates and views fall back to this month', function () {
    $this->actingAs($this->owner)
        ->get(route('gym.appointments.index', ['date' => '2026-13-01', 'view' => 'year', 'day' => 'tomorrow']))
        ->assertOk()
        ->assertSee('December 2026')
        ->assertDontSee('appointment-dialog');
});

test('the filters narrow the calendar to a staff member, purpose and status', function () {
    appointmentOn('2026-12-18', ['customer_code' => 'M-MATCH', 'handled_by_id' => $this->trainer->id, 'purpose' => 'pt_session', 'status' => 'open']);
    appointmentOn('2026-12-18', ['customer_code' => 'M-OTHERSTAFF', 'handled_by_id' => $this->owner->id, 'purpose' => 'pt_session', 'status' => 'open']);
    appointmentOn('2026-12-18', ['customer_code' => 'M-OTHERPURPOSE', 'handled_by_id' => $this->trainer->id, 'purpose' => 'bmi_check', 'status' => 'open']);
    appointmentOn('2026-12-18', ['customer_code' => 'M-OTHERSTATUS', 'handled_by_id' => $this->trainer->id, 'purpose' => 'pt_session', 'status' => 'attended']);

    $this->actingAs($this->owner)
        ->get(route('gym.appointments.index', ['view' => 'list', 'staff' => $this->trainer->id, 'purpose' => 'pt_session', 'status' => 'open']))
        ->assertSee('M-MATCH')
        ->assertDontSee('M-OTHERSTAFF')
        ->assertDontSee('M-OTHERPURPOSE')
        ->assertDontSee('M-OTHERSTATUS')
        ->assertSee('<option value="pt_session" selected>', false);
});

test('unknown filter values are ignored', function () {
    appointmentOn('2026-12-18', ['customer_code' => 'M-SHOWN']);

    $this->actingAs($this->owner)
        ->get(route('gym.appointments.index', ['view' => 'list', 'staff' => 999999, 'purpose' => 'yoga', 'status' => 'confirmed']))
        ->assertOk()
        ->assertSee('M-SHOWN');
});

test('the week view shows the days from sunday to saturday', function () {
    appointmentOn('2026-12-13', ['customer_code' => 'M-SUNDAY']);
    appointmentOn('2026-12-19', ['customer_code' => 'M-SATURDAY']);
    appointmentOn('2026-12-20', ['customer_code' => 'M-NEXTWEEK']);

    $this->actingAs($this->owner)
        ->get(route('gym.appointments.index', ['view' => 'week']))
        ->assertSee('Dec 13 – 19, 2026')
        ->assertSeeInOrder(['Sun 12/13', 'M-SUNDAY', 'Sat 12/19', 'M-SATURDAY'])
        ->assertDontSee('M-NEXTWEEK');
});

test('the day view lists the day\'s appointments by time', function () {
    appointmentOn('2026-12-15', ['customer_code' => 'M-LATE', 'start_time' => '18:00', 'end_time' => '19:00']);
    appointmentOn('2026-12-15', ['customer_code' => 'M-EARLY', 'start_time' => '06:00', 'end_time' => '07:00']);
    appointmentOn('2026-12-16', ['customer_code' => 'M-TOMORROW']);

    $this->actingAs($this->owner)
        ->get(route('gym.appointments.index', ['view' => 'day']))
        ->assertSee('December 15, 2026')
        ->assertSeeInOrder(['06:00 AM – 07:00 AM', 'M-EARLY', '06:00 PM – 07:00 PM', 'M-LATE'])
        ->assertDontSee('M-TOMORROW');
});

test('the date range shows a list of appointments between the dates', function () {
    appointmentOn('2026-12-14', ['customer_code' => 'M-BEFORE']);
    appointmentOn('2026-12-15', ['customer_code' => 'M-FIRST']);
    appointmentOn('2026-12-17', ['customer_code' => 'M-LAST']);
    appointmentOn('2026-12-18', ['customer_code' => 'M-AFTER']);

    $this->actingAs($this->owner)
        ->get(route('gym.appointments.index', ['from' => '2026-12-15', 'to' => '2026-12-17']))
        ->assertSee('Dec 15, 2026 – Dec 17, 2026')
        ->assertSeeInOrder(['Tuesday', 'December 15, 2026', 'M-FIRST', 'Thursday', 'December 17, 2026', 'M-LAST'])
        ->assertDontSee('M-BEFORE')
        ->assertDontSee('M-AFTER');
});

test('previous and next keep the view and filters', function () {
    $this->actingAs($this->owner)
        ->get(route('gym.appointments.index', ['view' => 'week', 'status' => 'open']))
        ->assertSee(route('gym.appointments.index', ['view' => 'week', 'status' => 'open', 'date' => '2026-12-08']))
        ->assertSee(route('gym.appointments.index', ['view' => 'week', 'status' => 'open', 'date' => '2026-12-22']));
});

test('members cannot manage appointments', function () {
    $member = User::factory()->create();
    $appointment = appointmentOn('2026-12-18');

    $this->actingAs($member)->get(route('gym.appointments.index'))->assertForbidden();
    $this->actingAs($member)->post(route('gym.appointments.store'), appointmentForm())->assertForbidden();
    $this->actingAs($member)->put(route('gym.appointments.update', $appointment), appointmentForm())->assertForbidden();
    $this->actingAs($member)->delete(route('gym.appointments.destroy', $appointment))->assertForbidden();
});
