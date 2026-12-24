@php
    $groups = [
        'gender' => ['Traffic by Gender', ['male' => 'Male', 'female' => 'Female', 'other' => 'Other']],
        'daypart' => ['Checkin By day', ['morning' => 'Morning Checkins', 'afternoon' => 'Afternoon Checkins', 'evening' => 'Evening Checkins']],
        'age' => ['Checkins by Age', ['18-24' => '18-24', '25-34' => '25-34', '35-44' => '35-44', '45-54' => '45-54', '55-64' => '55-64']],
        'level' => ['Checkins by Level', [1 => 'Beginner', 2 => 'Intermediate', 3 => 'Advanced']],
        'subscription_status' => ['Subscription Status', ['active' => 'Active Members', 'inactive' => 'Inactive Members']],
        'present_checkin' => ['Present CheckIn with', ['expired' => 'Expire Subscription', 'about_to_expire' => 'About Expire Members', 'balance_due' => 'Balance Due']],
    ];
    $flags = [
        'current_traffic' => ['Current Traffic', 'Present Traffic'],
        'not_visit_2_weeks' => ['Bounced', 'Customers not visited gym from 2 weeks'],
        'irregular_by_date' => ['Irregular Member', 'Active Customers not visited By Date Filter'],
        'irregular_member' => ['Irregular Member', 'Active Customers not visited gym from 3 days'],
        'visit_2_weeks' => ['Regular Member', 'Customers visited gym at least once in past 2 weeks'],
        'balance_payment' => ['Balance Due', 'Members With Balance Payment'],
    ];
@endphp
<dialog id="traffic-filters" aria-labelledby="traffic-filter-title" class="fixed inset-0 m-auto max-h-[90dvh] w-full max-w-3xl overflow-y-auto rounded-xl border border-slate-200 bg-white p-0 shadow-xl backdrop:bg-slate-900/50">
    <form method="GET" action="{{ route('gym.attendance-reports.clients') }}">
        <div class="flex items-center justify-between border-b border-slate-200 p-5"><h2 id="traffic-filter-title" class="text-lg font-semibold">Traffic Filter</h2><button type="button" data-dialog-close aria-label="Close filters" class="text-2xl text-slate-400">&times;</button></div>
        @foreach(['search', 'from', 'to'] as $key)<input type="hidden" name="{{ $key }}" value="{{ $filter->get($key) }}">@endforeach
        <input type="hidden" name="period" value="custom">
        <div class="grid gap-5 p-5 sm:grid-cols-2">
            @foreach($groups as $key => [$label, $options])
                <fieldset class="space-y-2"><legend class="mb-2 text-sm font-semibold">{{ $label }}</legend>
                    @foreach($options as $value => $text)
                        <label class="flex items-center gap-2 text-sm text-slate-600"><input type="checkbox" name="{{ $key }}[]" value="{{ $value }}" @checked(in_array((string)$value, array_map('strval', $filter->get($key, [])), true)) class="size-4 accent-indigo-600">{{ $text }}</label>
                    @endforeach
                    @if($key === 'daypart')<p class="text-xs text-slate-400">Morning before 12 PM · Afternoon 12–5 PM · Evening after 5 PM</p>@endif
                </fieldset>
            @endforeach
            @foreach($flags as $key => [$label, $text])
                <fieldset><legend class="mb-2 text-sm font-semibold">{{ $label }}</legend><label class="flex items-start gap-2 text-sm text-slate-600"><input type="checkbox" name="{{ $key }}" value="1" @checked($filter->get($key)) class="mt-0.5 size-4 shrink-0 accent-indigo-600">{{ $text }}</label></fieldset>
            @endforeach
            <div><label for="category" class="mb-2 block text-sm font-semibold">Select Category</label><select name="category" id="category" class="{{ $inputClass }}"><option value="">All</option>@foreach($plans->pluck('categories')->flatten()->filter()->unique()->sort() as $category)<option value="{{ $category }}" @selected($filter->get('category') === $category)>{{ str($category)->replace('_', ' ')->title() }}</option>@endforeach</select></div>
            <div><label for="membership_plan" class="mb-2 block text-sm font-semibold">Select Membership</label><select name="membership_plan" id="membership_plan" class="{{ $inputClass }}"><option value="">All</option>@foreach($plans as $plan)<option value="{{ $plan->id }}" @selected($filter->get('membership_plan') == $plan->id)>{{ $plan->name }}</option>@endforeach</select></div>
        </div>
        <div class="flex justify-end gap-3 border-t border-slate-200 p-5"><button type="button" data-dialog-close class="{{ $buttonClass }}">Close</button><button class="rounded-lg bg-indigo-600 px-5 py-2 text-sm font-semibold text-white">Apply</button></div>
    </form>
</dialog>
