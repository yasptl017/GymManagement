@php
    use App\Models\MemberFeedback;
    use App\Support\EnquiryOptions;

    $bulkButton = 'inline-flex items-center gap-1.5 rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-sm font-medium text-slate-700 hover:bg-slate-50 disabled:cursor-not-allowed disabled:opacity-50';
@endphp

<x-layouts.admin title="Members Feedback" :panel="\App\Support\AdminPanel::Gym">
    <x-slot:header>
        <div>
            <nav class="mb-1 flex items-center gap-1 text-xs text-slate-500" aria-label="Breadcrumb">
                <a href="{{ route('gym.dashboard') }}" class="hover:text-slate-700">Dashboard</a>
                <x-admin.icon name="chevron-right" class="size-3" />
                <a href="{{ route('gym.members.index') }}" class="hover:text-slate-700">Members</a>
                <x-admin.icon name="chevron-right" class="size-3" />
                <span class="text-slate-700">Feedback</span>
            </nav>
            <div class="flex flex-wrap items-center gap-2">
                <h1 class="text-2xl font-semibold tracking-tight text-slate-900">FeedBack <span class="text-base font-normal text-slate-500">Listing</span></h1>
                <x-admin.branch-scope :branch="$selectedBranch" />
            </div>
            <p class="mt-1 text-sm text-slate-500">Answers members gave between {{ \Illuminate\Support\Carbon::parse($filters['from'])->format('M j, Y') }} and {{ \Illuminate\Support\Carbon::parse($filters['to'])->format('M j, Y') }}. Record feedback from a member's profile.</p>
        </div>
    </x-slot:header>

    @include('gym.fitness-center.partials.errors')

    <section class="rounded-xl border border-slate-200 bg-white">
        <form method="GET" action="{{ route('gym.members.feedback') }}" class="flex flex-col gap-4 p-5">
            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">
                <fieldset class="flex min-w-0 flex-col gap-1.5 sm:col-span-2">
                    <legend class="mb-1.5 text-sm font-medium text-slate-700">Period</legend>
                    <div class="flex flex-col gap-2 sm:flex-row sm:items-center">
                        <label for="from" class="sr-only">From</label>
                        <input id="from" type="date" name="from" value="{{ $filters['from'] }}" class="w-full min-w-0 rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/20 focus:outline-none">
                        <span class="text-xs text-slate-400">to</span>
                        <label for="to" class="sr-only">To</label>
                        <input id="to" type="date" name="to" value="{{ $filters['to'] }}" class="w-full min-w-0 rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/20 focus:outline-none">
                    </div>
                </fieldset>
                <x-form.select name="source_promotion" label="Source of Promotion" :options="EnquiryOptions::for('source_promotion')" :value="$filters['source_promotion'] ?? null" placeholder="All" />
                <x-form.select name="rating" label="Ratings" :options="[5 => '5 stars', 4 => '4 stars', 3 => '3 stars', 2 => '2 stars', 1 => '1 star']" :value="$filters['rating'] ?? null" placeholder="All Ratings" />
                <x-form.select name="gender" label="Gender" :options="EnquiryOptions::for('gender')" :value="$filters['gender'] ?? null" placeholder="All" />
                <x-form.select name="trainer" label="Trainers" :options="$trainers->pluck('name', 'id')->all()" :value="$filters['trainer'] ?? null" placeholder="All Trainers" />
                <x-form.select name="question_type" label="Question Type" :options="MemberFeedback::QUESTION_TYPES" :value="$filters['question_type'] ?? null" placeholder="All Types" />
                <x-form.select name="question" label="Question" :options="$questions->mapWithKeys(fn ($question) => [$question => $question])->all()" :value="$filters['question'] ?? null" placeholder="All Questions" class="min-w-0" />
            </div>
            <div class="flex justify-end gap-2">
                @if ($isFiltered)
                    <a href="{{ route('gym.members.feedback') }}" class="rounded-lg border border-slate-300 px-4 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50">Reset</a>
                @endif
                <button type="submit" class="rounded-lg bg-slate-900 px-6 py-2 text-sm font-semibold text-white hover:bg-slate-700">Submit</button>
            </div>
        </form>
    </section>

    <section class="rounded-xl border border-slate-200 bg-white">
        <div class="flex flex-wrap items-center gap-2 border-b border-slate-200 px-4 py-3">
            <span class="rounded-lg bg-indigo-50 px-3 py-1.5 text-sm font-medium text-indigo-700">Total Feedback: <span class="tabular-nums">{{ $feedback->total() }}</span></span>
            <span class="rounded-lg bg-amber-50 px-3 py-1.5 text-sm font-medium text-amber-800">Average Rating: <span class="tabular-nums">{{ $averageRating === null ? '—' : number_format((float) $averageRating, 1).' / 5' }}</span> <span class="font-normal">({{ $ratingCount }} {{ str('rating')->plural($ratingCount) }})</span></span>
            <span class="mr-auto text-sm text-slate-500"><span data-selected-count>0</span> selected</span>
            <button type="button" data-whatsapp-open data-whatsapp-noun="member,members" data-requires-selection disabled class="{{ $bulkButton }} text-emerald-700"><x-admin.icon name="chat" class="size-4" /> Send WhatsApp</button>
            <button type="button" data-dialog-open="sms-dialog" data-requires-selection disabled class="{{ $bulkButton }}">Send SMS</button>
            <button type="button" data-dialog-open="notification-dialog" data-requires-selection disabled class="{{ $bulkButton }}">Send Notification</button>
        </div>

        @if ($feedback->isEmpty())
            <p class="px-6 py-16 text-center text-sm text-slate-500">No feedback in this period.</p>
        @else
            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead class="bg-slate-50 text-xs font-medium tracking-wide text-slate-500 uppercase">
                        <tr>
                            <th scope="col" class="w-10 px-4 py-3"><input type="checkbox" data-select-all aria-label="Select all feedback" class="size-4 rounded border-slate-300 accent-indigo-600"></th>
                            <th scope="col" class="px-3 py-3">Member</th>
                            <th scope="col" class="px-3 py-3">Question</th>
                            <th scope="col" class="px-3 py-3">Answer</th>
                            <th scope="col" class="px-3 py-3">Trainer</th>
                            <th scope="col" class="px-3 py-3">Submitted</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 align-top">
                        @foreach ($feedback as $entry)
                            <tr>
                                <td class="px-4 py-3"><input type="checkbox" value="{{ $entry->id }}" data-client-id="{{ $entry->enquiry_id }}" data-select-row aria-label="Select feedback of {{ $entry->member->customer_name }}" class="size-4 rounded border-slate-300 accent-indigo-600"></td>
                                <td class="px-3 py-3">
                                    <a href="{{ route('gym.members.show', [$entry->member, 'tab' => 'feedback']) }}" class="font-medium text-slate-900 hover:text-indigo-600">{{ $entry->member->customer_name }}</a>
                                    <p class="text-xs text-slate-500">{{ $entry->member->contact_number ?? '—' }} · {{ $entry->branch->name }}</p>
                                </td>
                                <td class="px-3 py-3 text-slate-700">{{ $entry->question }}</td>
                                <td class="px-3 py-3">
                                    @if ($entry->question_type === 'rating')
                                        <span class="text-amber-500" aria-hidden="true">{{ str_repeat('★', (int) $entry->rating) }}<span class="text-slate-300">{{ str_repeat('★', 5 - (int) $entry->rating) }}</span></span>
                                        <span class="sr-only">{{ $entry->rating }} out of 5</span>
                                    @else
                                        <p class="max-w-md text-slate-700">{{ $entry->answer }}</p>
                                    @endif
                                </td>
                                <td class="px-3 py-3 text-slate-700">{{ $entry->trainer?->name ?? '—' }}</td>
                                <td class="px-3 py-3 text-xs whitespace-nowrap text-slate-500">{{ $entry->submitted_at->format('M j, Y g:i A') }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            @if ($feedback->hasPages())
                <div class="border-t border-slate-200 px-5 py-3">{{ $feedback->links() }}</div>
            @endif
        @endif
    </section>

    @include('gym.enquiries.partials.message-dialogs')
    @include('gym.enquiries.partials.whatsapp-dialog')
</x-layouts.admin>
