<?php

use App\Models\AccountReceipt;
use App\Models\Branch;
use App\Models\Enquiry;
use App\Models\Gym;
use App\Models\MemberImportError;
use App\Models\MembershipPlan;
use App\Models\Subscription;
use App\Support\MemberImporter;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->travelTo('2026-12-24 10:00:00');
    $this->gym = Gym::factory()->create();
    $this->branch = Branch::factory()->for($this->gym)->create();
    $this->owner = $this->gym->owner;
    $this->plan = MembershipPlan::factory()->for($this->gym)->create(['name' => '3 MONTH', 'tenure' => 3, 'tenure_unit' => 'month', 'price' => 3000]);
});

/**
 * @param  list<list<string>>  $rows
 */
function memberCsv(array $rows, array $header = MemberImporter::COLUMNS): UploadedFile
{
    $lines = array_map(fn (array $cells): string => implode(',', $cells), [$header, ...$rows]);

    return UploadedFile::fake()->createWithContent('members.csv', implode("\n", $lines));
}

test('good rows become members with their subscription and payment', function () {
    $file = memberCsv([
        ['Rahul', 'Shah', 'rahul@example.com', '+91', '98765 43210', 'Male', '18-06-1995', '01-12-2026', $this->plan->code, '01/12/2026', '', '', '1000', 'CH'],
        ['Meena', '', '', '', '9876500000', 'female', '', '', '', '', '', '', '', ''],
    ]);

    $this->actingAs($this->owner)
        ->post(route('gym.members.import.store'), ['branch_id' => $this->branch->id, 'file' => $file])
        ->assertRedirect(route('gym.members.index'))
        ->assertSessionHas('status', '2 members imported with 1 subscription.');

    $rahul = Enquiry::query()->where('mobile', '9876543210')->sole();
    expect($rahul->status)->toBe('converted')
        ->and($rahul->gender)->toBe('male')
        ->and($rahul->date_of_birth->toDateString())->toBe('1995-06-18');
    $subscription = Subscription::query()->where('enquiry_id', $rahul->id)->sole();
    expect($subscription->end_date->toDateString())->toBe('2027-02-28')
        ->and((float) $subscription->total_price)->toBe(3000.0)
        ->and((float) $subscription->paid_amount)->toBe(1000.0);
    expect(AccountReceipt::query()->where('subscription_id', $subscription->id)->sum('amount'))->toEqual(1000);
    expect(Enquiry::query()->where('mobile', '9876500000')->sole()->subscriptions()->exists())->toBeFalse();
});

test('bad rows are kept as incorrect entries with their reasons', function () {
    Enquiry::factory()->for($this->branch)->create(['mobile' => '9000000001']);
    $file = memberCsv([
        ['Asha', '', '', '', '9000000001', 'female', '', '', '', '', '', '', '', ''],
        ['', '', '', '', '12345', 'robot', '', '', 'MP-999999', '2026-12-01', '', '', '', ''],
        ['Kiran', '', '', '', '9000000002', 'male', '', '', $this->plan->code, '2026-12-01', '', '3000', '5000', ''],
    ]);

    $this->actingAs($this->owner)
        ->post(route('gym.members.import.store'), ['branch_id' => $this->branch->id, 'file' => $file])
        ->assertRedirect(route('gym.members.import.errors'));

    expect(Enquiry::query()->count())->toBe(1);
    $errors = MemberImportError::query()->orderBy('line')->get();
    expect($errors->pluck('line')->all())->toBe([2, 3, 4])
        ->and($errors[0]->errors)->toContain('A client with this mobile number already exists in the branch.')
        ->and($errors[1]->errors)->toContain('The plan code does not match any of your membership plans.')
        ->and(count($errors[1]->errors))->toBeGreaterThanOrEqual(4)
        ->and($errors[2]->errors)->toBe(['The paid amount is more than the total price.']);

    $this->actingAs($this->owner)->get(route('gym.members.import.errors'))
        ->assertOk()
        ->assertSee(['Asha', 'Kiran', 'The paid amount is more than the total price.']);
});

test('a file without the required columns is refused', function () {
    $file = memberCsv([['Rahul', '9876543210']], ['first_name', 'mobile']);

    $this->actingAs($this->owner)
        ->from(route('gym.members.import.create'))
        ->post(route('gym.members.import.store'), ['branch_id' => $this->branch->id, 'file' => $file])
        ->assertRedirect(route('gym.members.import.create'))
        ->assertSessionHasErrors('file');

    expect(Enquiry::query()->count())->toBe(0);
});

test('members cannot be imported into a branch of another gym', function () {
    $foreign = Branch::factory()->create();

    $this->actingAs($this->owner)
        ->post(route('gym.members.import.store'), ['branch_id' => $foreign->id, 'file' => memberCsv([])])
        ->assertSessionHasErrors('branch_id');
});

test('incorrect entries can be exported and removed, but only the gym\'s own', function () {
    $own = MemberImportError::factory()->create(['branch_id' => $this->branch->id, 'row' => ['first_name' => '=cmd', 'mobile' => '9'], 'errors' => ['Bad mobile.']]);
    $foreign = MemberImportError::factory()->create();

    $export = $this->actingAs($this->owner)->get(route('gym.members.import.export'));
    $export->assertOk();
    expect($export->streamedContent())->toContain("'=cmd")->toContain('Bad mobile.');

    $this->actingAs($this->owner)
        ->delete(route('gym.members.import.destroy'), ['ids' => [$own->id, $foreign->id]])
        ->assertRedirect(route('gym.members.import.errors'))
        ->assertSessionHas('status', '1 incorrect entry removed.');

    expect(MemberImportError::query()->pluck('id')->all())->toBe([$foreign->id]);
});

test('the import page lists plan codes and the format downloads', function () {
    $this->actingAs($this->owner)->get(route('gym.members.import.create'))->assertOk()->assertSee([$this->plan->code, 'Download CSV Format']);

    $template = $this->actingAs($this->owner)->get(route('gym.members.import.template'));
    expect($template->streamedContent())->toStartWith(implode(',', MemberImporter::COLUMNS));
});

test('the members list shows the subscription status counts', function () {
    $live = Enquiry::factory()->for($this->branch)->create(['status' => 'converted']);
    Subscription::factory()->for($this->branch)->for($live, 'member')->create(['start_date' => '2026-12-01', 'end_date' => '2027-02-28']);
    Enquiry::factory()->for($this->branch)->create(['status' => 'converted']);

    $this->actingAs($this->owner)->get(route('gym.members.index'))
        ->assertOk()
        ->assertSeeInOrder(['Total Active', '1', 'Inactive', '0', 'No Subscription', '1', 'Pending', '0'])
        ->assertSee(['Import Members', 'Incorrect Entries', 'View Analysis']);
});
