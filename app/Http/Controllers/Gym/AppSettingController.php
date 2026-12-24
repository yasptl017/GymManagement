<?php
namespace App\Http\Controllers\Gym;
use App\Http\Controllers\Controller;
use App\Http\Requests\Gym\SaveAppSettingRequest;
use App\Models\AppSetting;
use App\Support\AppSettingOptions;
use App\Support\BranchContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Throwable;
class AppSettingController extends Controller
{
    public function edit(Request $request, string $page, BranchContext $context): View
    {
        $fields = AppSettingOptions::fields($page);
        $context->gymOrFail();
        $request->validate(['branch_id' => ['nullable', 'integer']]);
        $branch = $request->filled('branch_id') ? $context->branches()->firstWhere('id', $request->integer('branch_id')) : ($context->selected() ?? $context->branches()->first());
        abort_if($request->filled('branch_id') && ! $branch, 404);
        $record = $branch ? AppSetting::query()->where('branch_id', $branch->id)->first() : null;
        return view('gym.app-settings.settings', ['page' => $page, 'title' => AppSettingOptions::PAGES[$page], 'fields' => $fields, 'values' => $record?->settings[$page] ?? [], 'branch' => $branch, 'branches' => $context->branches()]);
    }
    public function update(SaveAppSettingRequest $request, string $page, BranchContext $context): RedirectResponse
    {
        $branch = $context->branches()->firstWhere('id', $request->integer('branch_id'));
        abort_unless($branch, 404);
        $uploads = [];
        $obsolete = [];
        try {
            foreach (AppSettingOptions::fields($page) as $name => $field) {
                if ($field['type'] === 'file' && $request->hasFile($name)) {
                    $uploads[$name] = $request->file($name)->store('app-settings/'.$branch->id, 'local');
                    abort_unless($uploads[$name], 500, 'Image could not be saved.');
                }
            }
            DB::transaction(function () use ($branch, $request, $page, $uploads, &$obsolete): void {
                $branch->newQuery()->whereKey($branch->id)->lockForUpdate()->firstOrFail();
                $record = AppSetting::query()->where('branch_id', $branch->id)->first() ?? new AppSetting;
                $record->branch()->associate($branch);
                $settings = $record->settings ?? [];
                $values = $request->settings();
                foreach (AppSettingOptions::fields($page) as $name => $field) {
                    if ($field['type'] === 'file') {
                        $old = $settings[$page][$name] ?? null;
                        $values[$name] = $uploads[$name] ?? $old;
                        if (isset($uploads[$name]) && $old) {
                            $obsolete[] = $old;
                        }
                    }
                }
                $settings[$page] = $values;
                $record->settings = $settings;
                $record->save();
            });
        } catch (Throwable $exception) {
            Storage::disk('local')->delete(array_values(array_filter($uploads)));
            throw $exception;
        }
        Storage::disk('local')->delete($obsolete);
        return redirect()->route('gym.app-settings.settings.edit', ['page' => $page, 'branch_id' => $branch->id])->with('status', 'App settings saved.');
    }
    public function image(Request $request, string $page, string $field, BranchContext $context): StreamedResponse
    {
        $fields = AppSettingOptions::fields($page);
        abort_unless(($fields[$field]['type'] ?? null) === 'file', 404);
        $branch = $context->branches()->firstWhere('id', $request->integer('branch_id'));
        abort_unless($branch, 404);
        $record = AppSetting::query()->where('branch_id', $branch->id)->first();
        $path = $record?->settings[$page][$field] ?? null;
        abort_unless($path && Storage::disk('local')->exists($path), 404);
        return Storage::disk('local')->response($path, null, ['X-Content-Type-Options' => 'nosniff', 'Cache-Control' => 'private, no-store']);
    }
}
