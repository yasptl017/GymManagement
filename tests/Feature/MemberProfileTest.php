<?php

use App\Enums\UserRole;
use App\Jobs\SendSubscriptionReceipt;
use App\Models\AccountReceipt;
use App\Models\AppNotification;
use App\Models\BiometricCommand;
use App\Models\BiometricDevice;
use App\Models\Branch;
use App\Models\CatalogItem;
use App\Models\ClientDocument;
use App\Models\ComboOffer;
use App\Models\Enquiry;
use App\Models\EnquiryFollowUp;
use App\Models\Gym;
use App\Models\MemberAttendance;
use App\Models\MembershipPlan;
use App\Models\Subscription;
use App\Models\TrainerProfile;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Facades\Storage;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->travelTo('2026-12-24 10:00:00');
    Storage::fake('local');

    $this->gym = Gym::factory()->create();
    $this->branch = Branch::factory()->for($this->gym)->create(['name' => 'Sardar Ganj']);
    $this->owner = $this->gym->owner;
    $this->member = Enquiry::factory()->for($this->branch)->create([
        'customer_first_name' => 'Dharmik', 'customer_last_name' => 'Prajapati', 'status' => 'converted', 'client_rep_id' => $this->owner->id,
    ]);
    $this->foreign = Enquiry::factory()->for(Branch::factory())->create(['status' => 'converted']);
});

test('the profile shows the member details, balance, subscriptions and membership actions', function () {
    $subscription = Subscription::factory()->for($this->branch)->for($this->member, 'member')->partlyPaid(1000)
        ->create(['plan_name' => '3 MONTH', 'total_price' => 5000]);

    $this->actingAs($this->owner)
        ->get(route('gym.members.show', $this->member))
        ->assertOk()
        ->assertSee(['Dharmik Prajapati', $this->member->code, 'Balance Amount: ₹4,000.00', '3 MONTH', 'Medical History', 'Emergency Contact Details', 'Biometric Not Added'])
        ->assertSeeInOrder(['Freeze', 'Extension', 'DownGrade', 'Transfer', 'Upgrade'])
        ->assertSee(route('gym.accounts.subscriptions.show', $subscription).'#transaction-freeze', false)
        ->assertSee(route('gym.billing.create', ['member' => $this->member->code, 'kind' => 'trial']));
});

test('a member of another gym cannot be opened', function () {
    $this->actingAs($this->owner)->get(route('gym.members.show', $this->foreign))->assertNotFound();
});

test('each tab renders', function (string $tab, string $text) {
    $this->actingAs($this->owner)->get(route('gym.members.show', [$this->member, 'tab' => $tab]))->assertOk()->assertSee($text);
})->with([
    ['subscriptions', 'Member Subscriptions'],
    ['attendance', 'No check-ins recorded yet.'],
    ['workout', 'Add Workout'],
    ['follow-ups', 'No follow ups yet.'],
    ['documents', 'No documents uploaded.'],
    ['referrals', 'No one has been referred'],
    ['challenges', 'has not joined any challenge'],
    ['feedback', 'No feedback recorded yet.'],
]);

test('a photo can be uploaded and is served privately', function () {
    $this->actingAs($this->owner)
        ->post(route('gym.members.photo.update', $this->member), ['photo' => UploadedFile::fake()->image('me.jpg')])
        ->assertRedirect()->assertSessionHas('status', 'Profile picture updated.');

    $path = $this->member->refresh()->photo_path;
    Storage::disk('local')->assertExists($path);
    $this->get(route('gym.members.photo.show', $this->member))->assertOk();

    $this->actingAs($this->owner)->post(route('gym.members.photo.update', $this->member), ['photo' => UploadedFile::fake()->create('notes.pdf', 10, 'application/pdf')])
        ->assertSessionHasErrors('photo');
});

test('the medical questionnaire and emergency contact are saved', function () {
    $this->actingAs($this->owner)
        ->put(route('gym.members.medical.update', $this->member), ['answers' => ['asthma' => '1', 'diabetes' => '0'], 'notes' => 'Inhaler in bag'])
        ->assertRedirect(route('gym.members.show', $this->member));
    $this->put(route('gym.members.emergency.update', $this->member), ['name' => 'Ramesh', 'mobile' => '9876543210', 'relation' => 'father'])->assertRedirect();

    $this->member->refresh();
    expect($this->member->medical_history['answers']['asthma'])->toBeTrue()
        ->and($this->member->medical_history['answers']['diabetes'])->toBeFalse()
        ->and($this->member->medical_history['notes'])->toBe('Inhaler in bag')
        ->and($this->member->emergency_contact)->toBe(['name' => 'Ramesh', 'mobile' => '9876543210', 'relation' => 'father']);

    $this->put(route('gym.members.emergency.update', $this->member), ['mobile' => '12ab'])->assertSessionHasErrors('mobile');
});

test('documents are uploaded, downloaded and deleted only through their own member', function () {
    $this->actingAs($this->owner)
        ->post(route('gym.members.documents.store', $this->member), ['title' => 'Aadhaar', 'document_type' => 'aadhaar', 'document' => UploadedFile::fake()->create('aadhaar.pdf', 200, 'application/pdf')])
        ->assertRedirect(route('gym.members.show', [$this->member, 'tab' => 'documents']));

    $document = ClientDocument::query()->sole();
    expect($document->enquiry_id)->toBe($this->member->id)->and($document->original_name)->toBe('aadhaar.pdf')->and($document->document_type)->toBe('aadhaar');
    Storage::disk('local')->assertExists($document->path);

    $this->get(route('gym.members.documents.show', [$this->member, $document]))->assertOk()->assertDownload('aadhaar.pdf');

    $other = Enquiry::factory()->for($this->branch)->create();
    $this->get(route('gym.members.documents.show', [$other, $document]))->assertNotFound();

    $this->delete(route('gym.members.documents.destroy', [$this->member, $document]))->assertRedirect();
    expect(ClientDocument::query()->count())->toBe(0);
    Storage::disk('local')->assertMissing($document->path);

    $this->post(route('gym.members.documents.store', $this->member), ['title' => 'Script', 'document_type' => 'kyc', 'document' => UploadedFile::fake()->create('run.exe', 10)])
        ->assertSessionHasErrors('document');
});

test('assigning a combo offer adds a subscription per plan and pays them in order', function () {
    $monthly = MembershipPlan::factory()->for($this->gym)->create(['name' => '1 MONTH', 'price' => 2000, 'tenure' => 1, 'tenure_unit' => 'month']);
    $trial = MembershipPlan::factory()->for($this->gym)->create(['name' => '15 DAY', 'price' => 1000, 'tenure' => 15, 'tenure_unit' => 'day']);
    $combo = ComboOffer::factory()->for($this->gym)->create(['name' => 'Starter Combo']);
    $combo->membershipPlans()->attach([$monthly->id, $trial->id]);
    Bus::fake([SendSubscriptionReceipt::class]);

    $this->actingAs($this->owner)
        ->post(route('gym.members.combo.store', $this->member), ['combo_offer_id' => $combo->id, 'start_date' => '2026-12-24', 'received_amount' => 2500, 'payment_mode' => 'CH'])
        ->assertRedirect(route('gym.members.show', [$this->member, 'tab' => 'subscriptions']));

    $subscriptions = Subscription::query()->orderBy('id')->get();
    Bus::assertDispatchedAfterResponseTimes(SendSubscriptionReceipt::class, 2);
    expect($subscriptions)->toHaveCount(2)
        ->and($subscriptions[0]->only(['plan_name', 'paid_amount', 'payment_status']))->toBe(['plan_name' => '1 MONTH', 'paid_amount' => '2000.00', 'payment_status' => 'paid'])
        ->and($subscriptions[0]->end_date->toDateString())->toBe('2027-01-23')
        ->and($subscriptions[1]->only(['plan_name', 'paid_amount', 'payment_status']))->toBe(['plan_name' => '15 DAY', 'paid_amount' => '500.00', 'payment_status' => 'pending'])
        ->and($subscriptions[1]->end_date->toDateString())->toBe('2027-01-07')
        ->and(AccountReceipt::query()->sum('amount'))->toEqual(2500);

    $this->post(route('gym.members.combo.store', $this->member), ['combo_offer_id' => $combo->id, 'start_date' => '2026-12-24', 'received_amount' => 3500, 'payment_mode' => 'CH'])
        ->assertSessionHasErrors('received_amount');
    $otherCombo = ComboOffer::factory()->create();
    $this->post(route('gym.members.combo.store', $this->member), ['combo_offer_id' => $otherCombo->id, 'start_date' => '2026-12-24'])
        ->assertSessionHasErrors('combo_offer_id');
});

test('biometric operations are queued for the devices of the member branch', function () {
    $this->actingAs($this->owner)
        ->put(route('gym.members.biometric.update', $this->member), ['action' => 'add'])
        ->assertSessionHasErrors('biometric');
    expect($this->member->refresh()->biometric_status)->toBeNull();

    $device = BiometricDevice::factory()->for($this->branch)->create();
    BiometricDevice::factory()->create();

    $this->put(route('gym.members.biometric.update', $this->member), ['action' => 'add'])->assertSessionHas('status');
    $this->put(route('gym.members.biometric.update', $this->member), ['action' => 'block'])->assertSessionHas('status');

    $commands = BiometricCommand::query()->orderBy('id')->get();
    expect($commands)->toHaveCount(2)
        ->and($commands->pluck('biometric_device_id')->unique()->all())->toBe([$device->id])
        ->and($commands[0]->command)->toStartWith("DATA UPDATE USERINFO PIN={$this->member->id}\tName=Dharmik Prajapati")
        ->and($commands[1]->command)->toBe("DATA DELETE USERINFO PIN={$this->member->id}")
        ->and($this->member->refresh()->biometric_status)->toBe('blocked');
});

test('a member joins a challenge with one of its teams', function () {
    $challenge = CatalogItem::factory()->for($this->branch)->kind('challenges')->create(['name' => '30 Day Shred', 'starts_on' => '2026-12-01', 'ends_on' => '2026-12-31']);
    $team = CatalogItem::factory()->for($this->branch)->kind('challenge-teams')->create(['name' => 'Tigers', 'parent_id' => $challenge->id]);
    $otherTeam = CatalogItem::factory()->for($this->branch)->kind('challenge-teams')->create();

    $this->actingAs($this->owner)
        ->post(route('gym.members.challenges.store', $this->member), ['challenge_id' => $challenge->id, 'team_id' => $otherTeam->id])
        ->assertSessionHasErrors('team_id');
    $this->post(route('gym.members.challenges.store', $this->member), ['challenge_id' => $challenge->id, 'team_id' => $team->id])->assertRedirect();

    $this->get(route('gym.members.show', [$this->member, 'tab' => 'challenges']))->assertSee(['30 Day Shred', 'Team Tigers']);

    $this->delete(route('gym.members.challenges.destroy', [$this->member, $challenge]))->assertRedirect();
    expect($this->member->challenges()->count())->toBe(0);

    $foreignChallenge = CatalogItem::factory()->kind('challenges')->create();
    $this->post(route('gym.members.challenges.store', $this->member), ['challenge_id' => $foreignChallenge->id])->assertSessionHasErrors('challenge_id');
});

test('a notification is sent to the member alone', function () {
    $this->actingAs($this->owner)
        ->post(route('gym.members.notification.store', $this->member), ['title' => 'Renewal', 'body' => 'Your plan ends soon'])
        ->assertSessionHas('status');

    $notification = AppNotification::query()->sole();
    expect($notification->recipient_count)->toBe(1)
        ->and($notification->recipients()->pluck('enquiries.id')->all())->toBe([$this->member->id])
        ->and($notification->audience_label)->toBe('Single Member');
});

test('without a linked whatsapp number the message opens in whatsapp', function () {
    $this->member->update(['country_code' => '+91', 'mobile' => '7203815579']);

    $this->actingAs($this->owner)
        ->post(route('gym.members.whatsapp.store', $this->member), ['body' => 'Hi Dharmik'])
        ->assertRedirect('https://wa.me/917203815579?text=Hi%20Dharmik');
});

test('a workout and diet plan of the gym are assigned with body details', function () {
    $workout = CatalogItem::factory()->for($this->branch)->create(['name' => 'Push Pull Legs']);
    $foreignPlan = CatalogItem::factory()->create();

    $this->actingAs($this->owner)
        ->put(route('gym.members.workout.update', $this->member), ['workout_plan_id' => $foreignPlan->id])
        ->assertSessionHasErrors('workout_plan_id');
    $this->put(route('gym.members.workout.update', $this->member), ['workout_plan_id' => $workout->id, 'weight_kg' => 72, 'height_cm' => 175, 'goal' => 'Fat Loss', 'level' => 'Beginner'])
        ->assertRedirect(route('gym.members.show', [$this->member, 'tab' => 'workout']));

    expect($this->member->refresh()->workout_assignment)->toMatchArray(['workout_plan_id' => $workout->id, 'goal' => 'Fat Loss', 'assigned_by' => $this->owner->id]);
    $this->get(route('gym.members.show', [$this->member, 'tab' => 'workout']))->assertSee(['Assigned Workout Plan: Push Pull Legs', 'BMI 23.5']);
});

test('feedback is recorded as a rating or a written answer', function () {
    $this->actingAs($this->owner)
        ->post(route('gym.members.feedback.store', $this->member), ['question' => 'How was the class?', 'question_type' => 'rating', 'rating' => 4])
        ->assertRedirect();
    $this->post(route('gym.members.feedback.store', $this->member), ['question' => 'Suggestions?', 'question_type' => 'text'])
        ->assertSessionHasErrors('answer');

    expect($this->member->feedback()->sole()->only(['question', 'rating', 'answer']))->toBe(['question' => 'How was the class?', 'rating' => 4, 'answer' => null]);
});

test('quick billing opened for personal training lists only personal training plans', function () {
    $pt = MembershipPlan::factory()->for($this->gym)->personalTraining()->create(['name' => 'PT 12 Sessions']);
    MembershipPlan::factory()->for($this->gym)->create(['name' => 'Gym Only']);

    $this->actingAs($this->owner)
        ->get(route('gym.billing.create', ['member' => $this->member->code, 'kind' => 'pt', 'plan' => $pt->id]))
        ->assertOk()
        ->assertSee(['Showing Personal Training plans.', 'PT 12 Sessions'])
        ->assertDontSee('Gym Only')
        ->assertViewHas('values', fn (array $values): bool => $values['membership_plan_id'] === $pt->id);
});

test('the attendance tab filters by date and counts total and unique check-ins', function () {
    foreach (['2026-12-01 07:00', '2026-12-01 18:00', '2026-12-10 07:00', '2026-11-20 07:00'] as $time) {
        MemberAttendance::factory()->create(['enquiry_id' => $this->member->id, 'branch_id' => $this->branch->id, 'checked_in_at' => $time, 'checked_out_at' => null]);
    }

    $this->actingAs($this->owner)
        ->get(route('gym.members.show', [$this->member, 'tab' => 'attendance', 'from' => '2026-12-01', 'to' => '2026-12-31']))
        ->assertOk()
        ->assertViewHas('filteredVisitCount', 3)
        ->assertViewHas('uniqueVisitDays', 2)
        ->assertSee('Delete Attendance')
        ->assertDontSee('Fri, Nov 20, 2026');
});

test('a weekly workout routine is built day by day, filling type and body part from the exercise library', function () {
    CatalogItem::factory()->kind('exercises', ['exercise_type' => 'Weight Training', 'body_part' => 'Chest'])->create(['name' => 'Bench Press', 'branch_id' => null]);

    $this->actingAs($this->owner)->post(route('gym.members.workout.exercises.store', $this->member), ['day' => 'funday', 'exercise' => 'Bench Press'])
        ->assertSessionHasErrors('day');
    $this->post(route('gym.members.workout.exercises.store', $this->member), ['day' => 'monday', 'exercise' => 'bench press', 'sets' => 3, 'reps' => '12-10-8'])
        ->assertRedirect(route('gym.members.show', [$this->member, 'tab' => 'workout']));
    $this->post(route('gym.members.workout.exercises.store', $this->member), ['day' => 'wednesday', 'exercise' => 'Plank', 'exercise_type' => 'Core', 'body_part' => 'Abs', 'time' => '60 sec']);

    $monday = $this->member->refresh()->workout_assignment['schedule']['monday'][0];
    expect($monday)->toMatchArray(['exercise' => 'bench press', 'exercise_type' => 'Weight Training', 'body_part' => 'Chest', 'sets' => 3, 'reps' => '12-10-8']);

    $this->put(route('gym.members.workout.update', $this->member), ['weight_kg' => 70, 'days' => '4']);
    expect($this->member->refresh()->workout_assignment)->toMatchArray(['days' => '4'])
        ->and($this->member->workout_assignment['schedule'])->toHaveKeys(['monday', 'wednesday']);

    $this->get(route('gym.members.show', [$this->member, 'tab' => 'workout']))
        ->assertSeeInOrder(['Weekly Workout', 'Monday', 'bench press', 'Chest', '12-10-8', 'Wednesday', 'Plank', '60 sec']);

    $this->delete(route('gym.members.workout.exercises.destroy', [$this->member, $monday['id']]))->assertSessionHas('status', 'Exercise removed.');
    expect($this->member->refresh()->workout_assignment['schedule'])->not->toHaveKey('monday');
    $this->delete(route('gym.members.workout.exercises.destroy', [$this->member, $monday['id']]))->assertNotFound();
    $this->post(route('gym.members.workout.exercises.store', $this->foreign), ['day' => 'monday', 'exercise' => 'Squat'])->assertNotFound();
});

test('the attendance tab shows how each check-in was recorded', function () {
    $this->actingAs($this->owner)->post(route('gym.check-ins.store', $this->member), ['action' => 'in']);
    MemberAttendance::factory()->create(['enquiry_id' => $this->member->id, 'branch_id' => $this->branch->id, 'checked_in_at' => '2026-12-20 07:00', 'source' => 'biometric']);

    expect(MemberAttendance::query()->where('recorded_by', $this->owner->id)->sole()->source)->toBe('manual');
    $this->get(route('gym.members.show', [$this->member, 'tab' => 'attendance']))
        ->assertSee(['Source', 'Manual · '.$this->owner->name, 'Biometric Device']);
});

test('follow up history lists who added and who handles each follow up', function () {
    $staff = gymStaff($this->gym, [$this->branch]);
    EnquiryFollowUp::factory()->for($this->member, 'enquiry')->create(['created_by' => $this->owner->id, 'assigned_to_id' => $staff->id, 'comment' => 'Call about renewal', 'next_followup_date' => '2026-12-30']);

    $this->actingAs($this->owner)->get(route('gym.members.show', [$this->member, 'tab' => 'follow-ups']))
        ->assertSeeInOrder(['Follow Up Type', 'Reminder Date', 'Added By', 'Follow Up By'])
        ->assertSeeInOrder(['Dec 30, 2026', 'Call about renewal', $this->owner->name, $staff->name]);
});

test('the old member code is shown and finds the member in search and at check-in', function () {
    $this->member->forceFill(['legacy_code' => 'YDL-16632542', 'customer_email' => null, 'city' => null, 'address_line_1' => null])->save();
    Subscription::factory()->for($this->branch)->for($this->member, 'member')->create(['end_date' => '2027-01-31']);

    $this->actingAs($this->owner)->get(route('gym.members.show', $this->member))
        ->assertSee(['Old Member Code', 'YDL-16632542', 'Add email', 'Add Location']);
    $this->get(route('gym.members.index', ['search' => '16632542']))->assertSee('Dharmik');
    $this->get(route('gym.check-ins.index', ['search_by' => 'member_code', 'search_query' => 'YDL-16632542']))->assertSee('Dharmik');
});

test('the edit subscription trainers are those of the member\'s branch', function () {
    $own = TrainerProfile::factory()->for($this->branch)->create(['user_id' => User::factory()->role(UserRole::Trainer)->create(['gym_id' => $this->gym->id, 'name' => 'Branchtrainer One'])]);
    $other = TrainerProfile::factory()->for(Branch::factory()->for($this->gym)->create())->create(['user_id' => User::factory()->role(UserRole::Trainer)->create(['gym_id' => $this->gym->id, 'name' => 'Othertrainer Two'])]);
    $subscription = Subscription::factory()->for($this->branch)->for($this->member, 'member')->create();

    $this->actingAs($this->owner)->get(route('gym.members.show', $this->member))->assertSee('Branchtrainer One')->assertDontSee('Othertrainer Two');
    $this->put(route('gym.accounts.subscriptions.update', $subscription), ['start_date' => '2026-12-01', 'end_date' => '2026-12-31', 'invoice_date' => '2026-12-01', 'trainer_id' => $other->user_id])
        ->assertSessionHasErrors('trainer_id');
    $this->put(route('gym.accounts.subscriptions.update', $subscription), ['start_date' => '2026-12-01', 'end_date' => '2026-12-31', 'invoice_date' => '2026-12-01', 'trainer_id' => $own->user_id])
        ->assertSessionHasNoErrors();
});

test('the emergency contact shows the guardian entered on the member form', function () {
    $this->member->update(['guardian_first_name' => 'Ramesh', 'guardian_last_name' => 'Prajapati', 'guardian_mobile' => '9898989898', 'guardian_email' => 'ramesh@example.test', 'guardian_relation' => 'Uncle']);

    $this->actingAs($this->owner)->get(route('gym.members.show', $this->member))->assertOk()
        ->assertSeeInOrder(['Emergency Contact Details', 'Ramesh Prajapati', '9898989898', 'ramesh@example.test', 'Uncle']);
});
