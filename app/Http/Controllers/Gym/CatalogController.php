<?php

namespace App\Http\Controllers\Gym;

use App\Http\Controllers\Controller;
use App\Http\Requests\Gym\SaveCatalogItemRequest;
use App\Models\CatalogItem;
use App\Support\AccountOptions;
use App\Support\BranchContext;
use App\Support\CatalogOptions;
use App\Support\Csv;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Throwable;

/**
 * The catalogue lists of the reference panel: workouts & diet, community, challenges, wallet, e-commerce and campaigns.
 */
class CatalogController extends Controller
{
    /** @return Builder<CatalogItem> */
    private function query(string $kind, BranchContext $context): Builder
    {
        CatalogOptions::definition($kind);
        $context->gymOrFail();

        return CatalogItem::query()->ofKind($kind)->whereIn('branch_id', $context->inScope()->pluck('id'));
    }

    private function authorizeItem(string $kind, CatalogItem $item, BranchContext $context): void
    {
        abort_unless(isset(CatalogOptions::KINDS[$kind]) && $item->kind === $kind && $context->branches()->contains('id', $item->branch_id), 404);
    }

    public function index(Request $request, string $kind, BranchContext $context): View|StreamedResponse
    {
        $definition = CatalogOptions::definition($kind);
        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:150'],
            'tab' => ['nullable', 'string', 'max:20'],
            'body_part' => ['nullable', Rule::in(array_keys(CatalogOptions::BODY_PARTS))],
            'parent_id' => ['nullable', 'integer'],
            'period' => ['nullable', Rule::in(array_keys(AccountOptions::PERIODS))],
            'from' => ['nullable', 'date_format:Y-m-d'],
            'to' => ['nullable', 'date_format:Y-m-d', Rule::when($request->filled('from'), 'after_or_equal:from')],
            'payment_type' => ['nullable', Rule::in(array_keys(CatalogOptions::PAYMENT_TYPES))],
            'payment_status' => ['nullable', Rule::in(array_keys(CatalogOptions::PAYMENT_STATUSES))],
            'status' => ['nullable', 'string', 'max:20'],
            'created_by' => ['nullable', 'integer'],
            'export' => ['nullable', Rule::in(['csv'])],
        ]);
        $query = $this->query($kind, $context)->with(['branch', 'parent', 'client', 'trainer', 'creator']);
        $tabs = $this->tabs($definition['tabs'] ?? null);
        $tab = array_key_exists($filters['tab'] ?? '', $tabs) ? $filters['tab'] : array_key_first($tabs);
        $this->filter($query, $definition, $filters, $tab);
        if (($filters['export'] ?? null) === 'csv') {
            abort_unless($definition['csv'] ?? false, 404);

            return $this->csv($kind, $definition, $query, $context);
        }
        $summary = ($definition['summary'] ?? false) ? $this->orderSummary(clone $query) : null;

        return view('gym.catalog.index', [
            'kind' => $kind, 'definition' => $definition, 'tabs' => $tabs, 'tab' => $tab, 'summary' => $summary,
            'items' => $query->latest('id')->paginate(25)->withQueryString(),
            'general' => $kind === 'exercises' ? $this->generalExercises($filters) : null,
            'parents' => $this->parents($definition, $context), 'branchNames' => $context->branches()->pluck('name', 'id')->all(),
            'employees' => $context->employees()->pluck('name', 'id')->all(),
            'selectedBranch' => $context->selected(),
        ]);
    }

    /**
     * @return array<string, string>
     */
    private function tabs(?string $tabs): array
    {
        return match ($tabs) {
            'dates' => ['active' => 'Active', 'expired' => 'Expired'],
            'active' => ['active' => 'Active', 'deactivated' => 'Deactivated'],
            'status' => ['pending' => 'Pending Post', 'active' => 'Active Post', 'declined' => 'Decline post', 'all' => 'All Post'],
            'verified' => ['all' => 'Show-All Recipe', 'verified' => 'Verified Recipe', 'unverified' => 'Non Verified Recipe'],
            default => [],
        };
    }

    /**
     * @param  Builder<CatalogItem>  $query
     * @param  array<string, mixed>  $definition
     * @param  array<string, mixed>  $filters
     */
    private function filter(Builder $query, array $definition, array $filters, ?string $tab): void
    {
        $query->when($filters['search'] ?? null, fn (Builder $query, string $search): Builder => $query->where(fn (Builder $match): Builder => $match->where('name', 'like', '%'.$search.'%')->orWhere('code', 'like', '%'.$search.'%')
            ->orWhereHas('client', fn (Builder $client): Builder => $client->where('customer_first_name', 'like', '%'.$search.'%')->orWhere('customer_last_name', 'like', '%'.$search.'%')->orWhere('mobile', 'like', '%'.$search.'%'))));
        match ($definition['tabs'] ?? null) {
            'dates' => $tab === 'expired' ? $query->whereDate('ends_on', '<', today()) : $query->whereDate('ends_on', '>=', today()),
            'active' => $query->where('is_active', $tab === 'active'),
            'status' => $tab === 'all' ? $query : $query->where('status', $tab),
            'verified' => $tab === 'all' ? $query : $query->where('is_active', $tab === 'verified'),
            default => $query,
        };
        $allowed = $definition['filters'] ?? [];
        if (in_array('body_part', $allowed, true) && ($filters['body_part'] ?? null)) {
            $query->where('data->body_part', $filters['body_part']);
        }
        if (in_array('parent_id', $allowed, true) && ($filters['parent_id'] ?? null)) {
            $query->where('parent_id', $filters['parent_id']);
        }
        foreach (['payment_type', 'payment_status'] as $key) {
            if (in_array($key, $allowed, true) && ($filters[$key] ?? null)) {
                $query->where('data->'.$key, $filters[$key]);
            }
        }
        if (in_array('status', $allowed, true) && ($filters['status'] ?? null)) {
            $query->where('status', $filters['status']);
        }
        if (in_array('created_by', $allowed, true) && ($filters['created_by'] ?? null)) {
            $query->where('created_by', $filters['created_by']);
        }
        if (in_array('period', $allowed, true)) {
            $range = AccountOptions::periodRange($filters['period'] ?? 'All_Data');
            [$from, $to] = $range ? [$range[0]->toDateString(), $range[1]->toDateString()] : [$filters['from'] ?? null, $filters['to'] ?? null];
            $query->when($from, fn (Builder $query, string $from): Builder => $query->whereDate('starts_on', '>=', $from))
                ->when($to, fn (Builder $query, string $to): Builder => $query->whereDate('starts_on', '<=', $to));
        }
    }

    /**
     * The order totals shown above Client Orders.
     *
     * @param  Builder<CatalogItem>  $query
     * @return array{total: float, received: float, pending: float, orders: int, items: int}
     */
    private function orderSummary(Builder $query): array
    {
        $orders = $query->get(['amount', 'data']);
        $total = (float) $orders->sum('amount');
        $received = (float) $orders->sum(fn (CatalogItem $order): float => (float) ($order->data['received_amount'] ?? 0));

        return ['total' => $total, 'received' => $received, 'pending' => $total - $received, 'orders' => $orders->count(), 'items' => (int) $orders->sum(fn (CatalogItem $order): int => (int) ($order->data['items_count'] ?? 0))];
    }

    /**
     * The super admin's exercises that every gym can use.
     *
     * @param  array<string, mixed>  $filters
     * @return LengthAwarePaginator<int, CatalogItem>
     */
    private function generalExercises(array $filters): LengthAwarePaginator
    {
        return CatalogItem::query()->ofKind('exercises')->whereNull('branch_id')->where('is_active', true)
            ->when($filters['search'] ?? null, fn (Builder $query, string $search): Builder => $query->where('name', 'like', '%'.$search.'%'))
            ->when($filters['body_part'] ?? null, fn (Builder $query, string $part): Builder => $query->where('data->body_part', $part))
            ->orderBy('id')->paginate(25, pageName: 'general')->withQueryString();
    }

    /**
     * The items a parent field can pick from, by field.
     *
     * @param  array<string, mixed>  $definition
     * @return array<string, array<int, string>>
     */
    private function parents(array $definition, BranchContext $context): array
    {
        return collect($definition['fields'])->filter(fn (array $field): bool => $field['type'] === 'parent')
            ->map(fn (array $field): array => CatalogItem::query()->ofKind($field['parent'])->whereIn('branch_id', $context->branches()->pluck('id'))->orderBy('name')->pluck('name', 'id')->all())
            ->all();
    }

    /**
     * @param  array<string, mixed>  $definition
     * @param  Builder<CatalogItem>  $query
     */
    private function csv(string $kind, array $definition, Builder $query, BranchContext $context): StreamedResponse
    {
        $branchNames = $context->branches()->pluck('name', 'id')->all();

        return response()->streamDownload(function () use ($definition, $query, $branchNames): void {
            $out = fopen('php://output', 'w');
            fputcsv($out, array_keys($definition['columns']), escape: '');
            foreach ($query->orderBy('id')->lazy(200) as $item) {
                fputcsv($out, array_map(fn (string $key): string => Csv::safeCell(CatalogOptions::cell($item, $key, $branchNames)), array_values($definition['columns'])), escape: '');
            }
            fclose($out);
        }, $kind.'.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    public function create(string $kind, BranchContext $context): View
    {
        $this->query($kind, $context);
        $definition = CatalogOptions::definition($kind);
        $defaults = collect($definition['fields'])->filter(fn (array $field): bool => array_key_exists('default', $field))->map(fn (array $field): mixed => $field['default'])->all();

        return $this->form($kind, new CatalogItem, $defaults, $context);
    }

    public function edit(string $kind, CatalogItem $item, BranchContext $context): View
    {
        $this->authorizeItem($kind, $item, $context);

        return $this->form($kind, $item, [], $context);
    }

    /**
     * @param  array<string, mixed>  $defaults
     */
    private function form(string $kind, CatalogItem $item, array $defaults, BranchContext $context): View
    {
        $definition = CatalogOptions::definition($kind);

        return view('gym.catalog.form', [
            'kind' => $kind, 'definition' => $definition, 'item' => $item, 'defaults' => $defaults,
            'parents' => $this->parents($definition, $context), 'branches' => $context->branches(), 'selectedBranch' => $item->branch ?? $context->selected(),
            'trainers' => $context->trainers()->pluck('name', 'id')->all(),
        ]);
    }

    public function store(SaveCatalogItemRequest $request, string $kind, BranchContext $context): RedirectResponse
    {
        $this->query($kind, $context);
        $item = new CatalogItem;
        $item->kind = $kind;
        $item->created_by = $request->user()->id;

        return $this->save($request, $kind, $item, $context);
    }

    public function update(SaveCatalogItemRequest $request, string $kind, CatalogItem $item, BranchContext $context): RedirectResponse
    {
        $this->authorizeItem($kind, $item, $context);

        return $this->save($request, $kind, $item, $context);
    }

    private function save(SaveCatalogItemRequest $request, string $kind, CatalogItem $item, BranchContext $context): RedirectResponse
    {
        $definition = CatalogOptions::definition($kind);
        $branch = $context->branches()->firstWhere('id', $request->integer('branch_id'));
        abort_unless($branch, 404);
        $oldImage = $item->image_path;
        $newImage = null;
        try {
            DB::transaction(function () use ($request, $definition, $item, $branch, &$newImage): void {
                $data = $item->data ?? [];
                foreach ($definition['fields'] as $key => $field) {
                    $value = match ($field['type']) {
                        'client' => $request->client($key)?->id,
                        'parent' => $request->parentItem($key)?->id,
                        'multiselect' => array_map('intval', (array) $request->validated($key, [])),
                        'boolean' => $request->boolean($key),
                        'image' => null,
                        default => $request->validated($key),
                    };
                    if ($field['type'] === 'image') {
                        if ($request->hasFile($key)) {
                            $newImage = $request->file($key)->store('catalog/'.$branch->id, 'local');
                            abort_unless($newImage, 500, 'Image could not be saved.');
                            $item->image_path = $newImage;
                        }

                        continue;
                    }
                    isset($field['column']) ? $item->{$field['column']} = $value : $data[$key] = $value;
                }
                $item->branch()->associate($branch);
                if ($item->kind === 'activity-sessions') {
                    $this->priceSession($item, $data);
                }
                $item->data = $data;
                $item->save();
                if (isset($definition['code']) && ! $item->code) {
                    $item->code = $definition['code'].'-'.str_pad((string) $item->id, 5, '0', STR_PAD_LEFT);
                    $item->save();
                }
                if ($item->kind === 'activity-sessions') {
                    $this->chargeWallet($item, $request->user()->id);
                }
            });
        } catch (Throwable $exception) {
            if ($newImage) {
                Storage::disk('local')->delete($newImage);
            }
            throw $exception;
        }
        if ($newImage && $oldImage) {
            Storage::disk('local')->delete($oldImage);
        }

        return redirect()->route('gym.catalog.index', $kind)->with('status', $definition['singular'].' saved.');
    }

    /**
     * An activity session costs the activity's price, per hour unless the activity is one-time.
     *
     * @param  array<string, mixed>  $data
     */
    private function priceSession(CatalogItem $session, array $data): void
    {
        $activity = CatalogItem::query()->findOrFail($session->parent_id);
        $session->name = $activity->name;
        $session->starts_on = substr((string) $data['started_at'], 0, 10);
        $session->amount = CatalogOptions::sessionAmount($activity, CatalogOptions::consumedHours($data));
    }

    /**
     * Debits the client's wallet for an activity session, keeping one wallet entry per session.
     */
    private function chargeWallet(CatalogItem $session, int $userId): void
    {
        $transaction = CatalogItem::query()->ofKind('wallet-transactions')->whereKey($session->data['transaction_id'] ?? 0)->first() ?? new CatalogItem;
        $transaction->kind = 'wallet-transactions';
        $transaction->created_by ??= $userId;
        $transaction->branch_id = $session->branch_id;
        $transaction->enquiry_id = $session->enquiry_id;
        $transaction->fill(['name' => $session->name, 'status' => 'Debit', 'amount' => $session->amount, 'starts_on' => $session->starts_on, 'data' => ['notes' => 'Activity: '.$session->name, 'session_id' => $session->id]]);
        $transaction->save();
        if (($session->data['transaction_id'] ?? null) !== $transaction->id) {
            $session->data = [...$session->data, 'transaction_id' => $transaction->id];
            $session->save();
        }
    }

    public function destroy(string $kind, CatalogItem $item, BranchContext $context): RedirectResponse
    {
        $this->authorizeItem($kind, $item, $context);
        $this->remove(collect([$item]));

        return redirect()->route('gym.catalog.index', $kind)->with('status', CatalogOptions::KINDS[$kind]['singular'].' deleted.');
    }

    /**
     * Deletes items with their images and, for activity sessions, their wallet entries.
     *
     * @param  Collection<int, CatalogItem>  $items
     */
    private function remove(Collection $items): void
    {
        $images = $items->pluck('image_path')->filter()->values()->all();
        DB::transaction(function () use ($items): void {
            foreach ($items as $item) {
                if ($item->kind === 'activity-sessions' && isset($item->data['transaction_id'])) {
                    CatalogItem::query()->ofKind('wallet-transactions')->whereKey($item->data['transaction_id'])->delete();
                }
                $item->delete();
            }
        });
        Storage::disk('local')->delete($images);
    }

    public function bulk(Request $request, string $kind, BranchContext $context): RedirectResponse
    {
        $definition = CatalogOptions::definition($kind);
        $actions = array_keys($definition['actions']);
        if (isset($definition['fields']['is_public'])) {
            array_push($actions, 'public', 'private');
        }
        $data = $request->validate(['ids' => ['required', 'array', 'min:1', 'max:100'], 'ids.*' => ['required', 'integer', 'distinct'], 'action' => ['required', Rule::in($actions)]]);
        $items = $this->query($kind, $context)->whereKey($data['ids'])->get();
        abort_unless($items->count() === count($data['ids']), 404);
        if ($data['action'] === 'delete') {
            $this->remove($items);
        } else {
            $this->query($kind, $context)->whereKey($data['ids'])->update(match ($data['action']) {
                'activate' => ['is_active' => true],
                'deactivate' => ['is_active' => false],
                'public' => ['is_public' => true],
                'private' => ['is_public' => false],
                'accept' => ['status' => 'active'],
                'decline' => ['status' => 'declined'],
            });
        }

        return back()->with('status', 'Selected items updated.');
    }

    public function image(string $kind, CatalogItem $item, BranchContext $context): StreamedResponse
    {
        $general = $kind === 'exercises' && $item->kind === 'exercises' && $item->branch_id === null;
        if (! $general) {
            $this->authorizeItem($kind, $item, $context);
        }
        abort_unless($item->image_path && Storage::disk('local')->exists($item->image_path), 404);

        return Storage::disk('local')->response($item->image_path, null, ['X-Content-Type-Options' => 'nosniff', 'Cache-Control' => 'private, no-store']);
    }

    /**
     * The printable diet plan the reference panel offers as Download PDF.
     */
    public function print(string $kind, CatalogItem $item, BranchContext $context): View
    {
        $this->authorizeItem($kind, $item, $context);
        abort_unless(CatalogOptions::KINDS[$kind]['print'] ?? false, 404);

        return view('gym.catalog.print', ['item' => $item->load(['branch', 'trainer']), 'definition' => CatalogOptions::KINDS[$kind]]);
    }

    /**
     * Adds recipes from a CSV file whose header row names the import columns.
     */
    public function import(Request $request, string $kind, BranchContext $context): RedirectResponse
    {
        $columns = CatalogOptions::definition($kind)['import'] ?? abort(404);
        $request->validate(['file' => ['required', 'file', 'mimes:csv,txt', 'max:2048'], 'branch_id' => ['required', 'integer', Rule::in($context->branches()->pluck('id')->all())]]);
        $handle = fopen($request->file('file')->getRealPath(), 'r');
        $header = array_map(fn (?string $cell): string => strtolower(trim((string) $cell, " \u{FEFF}")), fgetcsv($handle, escape: '') ?: []);
        $missing = array_diff(['name', 'quantity', 'units', 'calorie'], $header);
        if ($missing !== []) {
            fclose($handle);

            return back()->withErrors(['file' => 'The CSV header must include: '.implode(', ', $missing).'.']);
        }
        $rows = [];
        $line = 1;
        while (($cells = fgetcsv($handle, escape: '')) !== false && count($rows) <= 1000) {
            $line++;
            if ($cells === [null]) {
                continue;
            }
            $row = array_intersect_key(array_combine($header, array_pad(array_slice($cells, 0, count($header)), count($header), null)), array_flip($columns));
            $validator = validator($row, ['name' => ['required', 'string', 'max:200'], 'quantity' => ['required', 'numeric', 'min:0'], 'units' => ['required', Rule::in(array_keys(CatalogOptions::UNITS))], 'calorie' => ['required', 'numeric', 'min:0'], 'proteins' => ['nullable', 'numeric', 'min:0'], 'fats' => ['nullable', 'numeric', 'min:0'], 'carbs' => ['nullable', 'numeric', 'min:0'], 'fibers' => ['nullable', 'numeric', 'min:0'], 'prep_time' => ['nullable', 'integer', 'min:0'], 'notes' => ['nullable', 'string', 'max:5000']]);
            if ($validator->fails()) {
                fclose($handle);

                return back()->withErrors(['file' => 'Line '.$line.': '.$validator->errors()->first()]);
            }
            $rows[] = $row;
        }
        fclose($handle);
        if (count($rows) > 1000) {
            return back()->withErrors(['file' => 'Import at most 1000 recipes at a time.']);
        }
        DB::transaction(function () use ($rows, $kind, $request): void {
            foreach ($rows as $row) {
                $recipe = new CatalogItem(['name' => $row['name'], 'is_active' => true, 'data' => [...array_diff_key($row, ['name' => true]), 'is_veg' => in_array(strtolower((string) ($row['is_veg'] ?? '')), ['1', 'yes', 'true', 'veg'], true)]]);
                $recipe->kind = $kind;
                $recipe->branch_id = $request->integer('branch_id');
                $recipe->created_by = $request->user()->id;
                $recipe->save();
            }
        });

        return back()->with('status', count($rows).' recipes imported.');
    }
}
