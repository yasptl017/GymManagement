<?php

namespace App\Http\Controllers\Gym;

use App\Http\Controllers\Controller;
use App\Http\Requests\Gym\ListClientsRequest;
use App\Http\Requests\Gym\StoreClientMeasurementRequest;
use App\Models\ClientMeasurement;
use App\Models\Enquiry;
use App\Support\AnalysisOptions;
use App\Support\BranchContext;
use App\Support\ClientAnalysis;
use App\Support\ClientFilter;
use App\Support\Csv;
use App\Support\Demographics;
use App\Support\EnquiryOptions;
use App\Support\MoneyAnalysis;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Traffic, Members, Enquiry FollowUp Stage, PT and Weight Loss analysis pages.
 */
class ClientAnalysisController extends Controller
{
    /**
     * Who is in now, check-ins over the last 30 days, and one week by weekday.
     */
    public function traffic(Request $request, BranchContext $branchContext): View
    {
        $filters = $this->clientFilters($request);
        $week = $request->validate(['week' => ['nullable', Rule::in(['current', 'last'])]])['week'] ?? 'current';
        $weekStart = today()->startOfWeek()->when($week === 'last', fn (Carbon $date) => $date->subWeek());
        $capacity = (int) $branchContext->inScope()->sum(fn ($branch): int => (int) ($branch->profile['capacity'] ?? 0));

        return view('gym.analysis.traffic', [
            'traffic' => (new ClientAnalysis($this->branchIds($branchContext), $filters))->traffic($weekStart, $capacity),
            'filters' => $filters,
            'week' => $week,
            'selectedBranch' => $branchContext->selected(),
        ]);
    }

    /**
     * Members by year, live and bounced members, check-in regularity and who they are.
     */
    public function members(Request $request, BranchContext $branchContext): View
    {
        $filters = $this->clientFilters($request);
        $year = AnalysisOptions::year($request);

        return view('gym.analysis.members', [
            'figures' => (new ClientAnalysis($this->branchIds($branchContext), $filters))->memberFigures($year),
            'filters' => $filters,
            'year' => $year,
            'selectedBranch' => $branchContext->selected(),
        ]);
    }

    /**
     * Open enquiries by follow-up stage and who they are.
     */
    public function stages(Request $request, BranchContext $branchContext): View
    {
        $filters = $this->clientFilters($request);

        return view('gym.analysis.stages', [
            'figures' => (new ClientAnalysis($this->branchIds($branchContext), $filters))->stageFigures(),
            'filters' => $filters,
            'selectedBranch' => $branchContext->selected(),
        ]);
    }

    /**
     * Personal training subscriptions, bounced PT members and each trainer's PT clients.
     */
    public function pt(Request $request, BranchContext $branchContext): View
    {
        $gym = $branchContext->gymOrFail();
        $trainers = $branchContext->trainers();
        $trainerId = $request->validate([
            'trainer' => ['nullable', Rule::in($trainers->pluck('id')->map(fn (int $id): string => (string) $id)->all())],
        ])['trainer'] ?? null;
        $money = new MoneyAnalysis($this->branchIds($branchContext), $gym->id);

        return view('gym.analysis.pt', [
            'figures' => ClientAnalysis::ptFigures($money->subscriptions(null, null), $trainerId === null ? null : (int) $trainerId, $money->staffNames(), $gym->id),
            'trainers' => $trainers,
            'trainerId' => $trainerId,
            'selectedBranch' => $branchContext->selected(),
        ]);
    }

    /**
     * Clients measured in a date range, with their first and latest weight in it.
     */
    public function weightLoss(ListClientsRequest $request, BranchContext $branchContext): View|StreamedResponse
    {
        $values = $request->validated();
        $from = Carbon::parse($values['from'] ?? today()->subDays(29));
        $to = Carbon::parse($values['to'] ?? today());
        $filter = new ClientFilter([...$values, 'from' => null, 'to' => null]);
        $inRange = fn (Builder|HasMany $query) => $query->whereBetween('measured_on', [$from->toDateString(), $to->toDateString()]);

        $clients = $filter->apply(Enquiry::query())
            ->whereIn('branch_id', $this->branchIds($branchContext))
            ->whereHas('measurements', $inRange)
            ->with(['measurements' => fn ($query) => $inRange($query)->orderBy('measured_on')->orderBy('id'), 'clientRep:id,name', 'assignedTrainer:id,name'])
            ->orderBy('customer_first_name');

        if ($request->boolean('export')) {
            return $this->weightLossCsv($clients->get());
        }

        $page = $clients->paginate(25)->withQueryString();

        return view('gym.analysis.weight-loss', [
            'clients' => $page->setCollection($page->getCollection()->map(fn (Enquiry $client): array => $this->weightLossRow($client))),
            'filter' => new ClientFilter([...$values, 'from' => $from->toDateString(), 'to' => $to->toDateString()]),
            'employeeOptions' => $branchContext->employees()->pluck('name', 'id')->all(),
            'trainerOptions' => $branchContext->trainers()->pluck('name', 'id')->all(),
            'selectedBranch' => $branchContext->selected(),
        ]);
    }

    /**
     * Record a client's weight and body fat.
     */
    public function storeMeasurement(StoreClientMeasurementRequest $request): RedirectResponse
    {
        $client = $request->client();
        $measurement = new ClientMeasurement($request->safe()->except('client_code'));
        $measurement->branch_id = $client->branch_id;
        $measurement->enquiry_id = $client->id;
        $measurement->recorded_by = $request->user()->id;
        $measurement->save();

        return back()->with('status', 'Measurement saved for '.trim($client->customer_first_name.' '.$client->customer_last_name).'.');
    }

    /**
     * @return array<string, mixed>
     */
    private function weightLossRow(Enquiry $client): array
    {
        /** @var Collection<int, ClientMeasurement> $measurements */
        $measurements = $client->measurements;
        $weights = $measurements->whereNotNull('weight_kg');
        $fats = $measurements->whereNotNull('body_fat');
        $change = fn (Collection $rows, string $column): ?float => $rows->count() > 1 ? round((float) $rows->last()->{$column} - (float) $rows->first()->{$column}, 2) : null;

        return [
            'client' => $client,
            'name' => trim($client->customer_first_name.' '.$client->customer_last_name),
            'count' => $measurements->count(),
            'first_on' => $measurements->first()?->measured_on,
            'last_on' => $measurements->last()?->measured_on,
            'first_weight' => $weights->first()?->weight_kg,
            'last_weight' => $weights->last()?->weight_kg,
            'weight_change' => $change($weights, 'weight_kg'),
            'first_fat' => $fats->first()?->body_fat,
            'last_fat' => $fats->last()?->body_fat,
            'fat_change' => $change($fats, 'body_fat'),
        ];
    }

    /**
     * @param  Collection<int, Enquiry>  $clients
     */
    private function weightLossCsv(Collection $clients): StreamedResponse
    {
        return response()->streamDownload(function () use ($clients): void {
            $output = fopen('php://output', 'w');
            fputcsv($output, ['Client ID', 'Name', 'Mobile', 'Gender', 'Client Rep', 'Assigned Coach', 'Measurements', 'First Date', 'First Weight (kg)', 'Latest Date', 'Latest Weight (kg)', 'Weight Change (kg)', 'First Body Fat (%)', 'Latest Body Fat (%)', 'Body Fat Change (%)']);
            foreach ($clients as $client) {
                $row = $this->weightLossRow($client);
                fputcsv($output, array_map(fn (mixed $value): string => Csv::safeCell($value), [
                    $client->code, $row['name'], $client->mobile, EnquiryOptions::label('gender', $client->gender), $client->clientRep?->name, $client->assignedTrainer?->name,
                    $row['count'], $row['first_on']?->toDateString(), $row['first_weight'], $row['last_on']?->toDateString(), $row['last_weight'], $row['weight_change'],
                    $row['first_fat'], $row['last_fat'], $row['fat_change'],
                ]));
            }
            fclose($output);
        }, 'weight-loss-analysis-'.now()->format('Y-m-d-His').'.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    /**
     * The gender, age group and level filters of the client analysis pages.
     *
     * @return array{gender?: ?string, age?: ?string, level?: ?string}
     */
    private function clientFilters(Request $request): array
    {
        return $request->validate([
            'gender' => ['nullable', Rule::in(Demographics::GENDERS)],
            'age' => ['nullable', Rule::in(EnquiryOptions::keys('age_band'))],
            'level' => ['nullable', Rule::in(array_map('strval', array_keys(Demographics::LEVELS)))],
        ]);
    }

    /**
     * @return list<int>
     */
    private function branchIds(BranchContext $branchContext): array
    {
        $branchContext->gymOrFail();

        return $branchContext->inScope()->pluck('id')->map(fn (mixed $id): int => (int) $id)->all();
    }
}
