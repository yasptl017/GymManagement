<?php

use App\Enums\UserRole;
use App\Models\Gym;
use App\Models\MembershipPlan;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->gym = Gym::factory()->create();
    $this->owner = $this->gym->owner;
});

/**
 * @param  list<list<string>>  $rows
 */
function planCsv(array $rows): UploadedFile
{
    $lines = ["\u{FEFF}plan_name,plan_price,tenure,tenure_unit,discounted_price,services,total_pt_sessions,description"];
    foreach ($rows as $row) {
        $lines[] = implode(',', $row);
    }

    return UploadedFile::fake()->createWithContent('plans.csv', implode("\n", $lines));
}

test('valid rows become plans of the gym and invalid rows are reported', function () {
    $this->actingAs($this->owner)
        ->post(route('gym.membership-plans.import.store'), ['upload_csv' => planCsv([
            ['3 MONTH', '5000', '3', 'Months', '4500', 'Cardio|Weight Training', '', 'Floor access'],
            ['PT 12', '9000', '1', 'month', '', 'Personal Training', '12', ''],
            ['', '100', '1', 'Days', '', 'Cardio', '', ''],
            ['Bad Service', '100', '1', 'Days', '', 'Underwater Rugby', '', ''],
            ['Too Cheap', '100', '1', 'Days', '200', 'Cardio', '', ''],
        ])])
        ->assertRedirect(route('gym.membership-plans.import.create'))
        ->assertSessionHas('status', '2 plans imported, 3 rejected.');

    $plans = MembershipPlan::query()->where('gym_id', $this->gym->id)->orderBy('id')->get();
    expect($plans)->toHaveCount(2)
        ->and($plans[0])->name->toBe('3 MONTH')->tenure->toBe(3)->tenure_unit->toBe('month')->created_by->toBe($this->owner->id)
        ->and((float) $plans[0]->discounted_price)->toBe(4500.0)
        ->and($plans[0]->categories)->toBe(['cardio', 'weight_training'])
        ->and($plans[1])->session_count->toBe(12);

    $this->get(route('gym.membership-plans.import.create'))
        ->assertSee('Row 4')->assertSee('Row 5 · Bad Service')->assertSee('Row 6 · Too Cheap');
});

test('a sheet without the mandatory columns is refused', function () {
    $this->actingAs($this->owner)
        ->post(route('gym.membership-plans.import.store'), ['upload_csv' => UploadedFile::fake()->createWithContent('plans.csv', "name,price\nA,1")])
        ->assertSessionHasErrors('upload_csv');

    expect(MembershipPlan::query()->count())->toBe(0);
});

test('the csv format downloads with the import columns', function () {
    $response = $this->actingAs($this->owner)->get(route('gym.membership-plans.import.template'))->assertOk();

    expect($response->streamedContent())->toStartWith('plan_name,plan_price,tenure,tenure_unit');
});

test('members cannot import plans', function () {
    $member = User::factory()->role(UserRole::Member)->create();

    $this->actingAs($member)->get(route('gym.membership-plans.import.create'))->assertForbidden();
    $this->actingAs($member)->post(route('gym.membership-plans.import.store'), ['upload_csv' => planCsv([['A', '1', '1', 'Days', '', 'Cardio', '', '']])])->assertForbidden();

    expect(MembershipPlan::query()->count())->toBe(0);
});
