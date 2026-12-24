<?php

use App\Models\AccountReceipt;
use App\Models\Branch;
use App\Models\Enquiry;
use App\Models\Gym;
use App\Models\Subscription;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Collection;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->travelTo('2026-12-24 10:00:00');

    $this->gym = Gym::factory()->create();
    $this->owner = $this->gym->owner;
    $this->sardar = Branch::factory()->for($this->gym)->create(['name' => 'Sardar Ganj', 'city' => 'Anand']);
    $this->vesu = Branch::factory()->for($this->gym)->create(['name' => 'Vesu', 'city' => 'Surat']);

    $subscription = Subscription::factory()->for($this->sardar)->between('2026-12-01', '2027-02-28')
        ->create(['invoice_date' => '2026-12-01', 'total_price' => 5000, 'paid_amount' => 3000]);
    AccountReceipt::factory()->for($subscription)->create(['paid_on' => '2026-12-24', 'amount' => 1000]);
    AccountReceipt::factory()->for($subscription)->create(['paid_on' => '2026-12-23', 'amount' => 1500]);
    AccountReceipt::factory()->for($subscription)->create(['paid_on' => '2026-10-05', 'amount' => 500]);
    AccountReceipt::factory()->for($subscription)->create(['paid_on' => '2026-12-24', 'amount' => 700, 'voided_at' => now()]);
    Subscription::factory()->for($this->vesu)->between('2026-06-01', '2026-06-30')
        ->create(['invoice_date' => '2026-06-01', 'total_price' => 2000, 'paid_amount' => 2000]);

    Enquiry::factory()->for($this->sardar)->create(['status' => 'open', 'enquiry_date' => '2026-12-24']);
    Enquiry::factory()->for($this->sardar)->create(['status' => 'open', 'enquiry_date' => '2026-12-23']);
    Enquiry::factory()->for($this->vesu)->create(['status' => 'closed', 'enquiry_date' => '2026-12-24']);
});

/**
 * @param  Collection<int, array<string, mixed>>  $rows
 * @return array<string, mixed>
 */
function analysisRow($rows, Branch $branch): array
{
    return $rows->firstWhere('name', $branch->name);
}

test('each branch shows its own enquiries, collections, balance and billing', function () {
    $this->actingAs($this->owner)
        ->get(route('gym.branches.analysis'))
        ->assertOk()
        ->assertSeeInOrder(['Branch Name', 'Area', 'Total Open Enquiries', 'Total Billing Amount', 'Sardar Ganj', 'Anand'])
        ->assertViewHas('rows', function ($rows): bool {
            expect(analysisRow($rows, $this->sardar))->toMatchArray([
                'open_enquiries' => 2,
                'today_enquiries' => 1,
                'yesterday_enquiries' => 1,
                'today_collection' => 1000.0,
                'yesterday_collection' => 1500.0,
                'collection' => 3000.0,
                'balance' => 2000.0,
                'billing' => 5000.0,
            ])->and(analysisRow($rows, $this->vesu))->toMatchArray([
                'open_enquiries' => 0,
                'today_enquiries' => 1,
                'collection' => 0.0,
                'billing' => 2000.0,
            ]);

            return true;
        });
});

test('the period limits total collection and billing', function () {
    $this->actingAs($this->owner)
        ->get(route('gym.branches.analysis', ['period' => 'This_Month']))
        ->assertOk()
        ->assertViewHas('rows', function ($rows): bool {
            expect(analysisRow($rows, $this->sardar))->toMatchArray(['collection' => 2500.0, 'billing' => 5000.0])
                ->and(analysisRow($rows, $this->vesu))->toMatchArray(['billing' => 0.0]);

            return true;
        });
});

test('the analysis exports as CSV', function () {
    $csv = $this->actingAs($this->owner)
        ->get(route('gym.branches.analysis', ['export' => 1, 'search' => 'Anand']))
        ->assertOk()
        ->assertDownload()
        ->streamedContent();

    expect($csv)->toContain('"Branch Name",Area')
        ->toContain('"Sardar Ganj",Anand,2,1,1,1000,1500,3000,2000,5000')
        ->not->toContain('Vesu');
});

test('another gym\'s branches are left out', function () {
    $foreign = Branch::factory()->create(['name' => 'Rival Branch']);
    Enquiry::factory()->for($foreign)->create(['status' => 'open']);

    $this->actingAs($this->owner)
        ->get(route('gym.branches.analysis'))
        ->assertOk()
        ->assertDontSee('Rival Branch')
        ->assertViewHas('rows', fn ($rows): bool => $rows->count() === 2);
});

test('the branches page links to the analysis', function () {
    $this->actingAs($this->owner)
        ->get(route('gym.branches.index'))
        ->assertOk()
        ->assertSee(route('gym.branches.analysis'));
});
