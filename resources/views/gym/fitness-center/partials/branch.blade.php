<x-form.select name="branch_id" label="Fitness Center" :options="$branches->pluck('name', 'id')->all()" :value="$editing?->branch_id ?? $selectedBranch?->id ?? $branches->first()?->id" required />
