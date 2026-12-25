@php
    $faqs = [
        'What is DLT registration?' => 'DLT (Distributed Ledger Technology) registration is mandated by TRAI for every business that sends SMS in India. Register your business (Principal Entity), sender ID and message templates on a DLT portal such as Jio, Vodafone Idea, Airtel or BSNL.',
        'How do I get a sender ID (header) approved?' => 'Apply on your DLT portal for a 6-letter alphabetic header, e.g. GYMFIT. Once approved, enter it in SMS Settings.',
        'How do I connect MSG91?' => 'Create an MSG91 account, link your DLT entity, then copy the auth key from MSG91 › Authkey into SMS Settings.',
        'What is a template ID?' => 'Every message must match a DLT-approved template. Add the template in MSG91 and copy its template ID into SMS Settings, or use it on Send Bulk Messages.',
        'Which variables can a template use?' => 'Bulk messages fill ##name## with each client\'s first name, and ##var1##, ##var2## and ##var3## with the values you type.',
        'Why did an SMS fail?' => 'Common reasons are a number on DND, a switched-off phone, a template that does not match the text, or no credits left. Failed SMS can be resent from the history pages.',
        'Are credits deducted for failed SMS?' => 'Operators deduct credits when they process an SMS, whether or not it reaches the phone.',
    ];
@endphp
<x-layouts.admin title="SMS Help Centre" :panel="\App\Support\AdminPanel::Gym">
    <x-slot:header>
        <div><h1 class="text-2xl font-semibold tracking-tight text-slate-900">SMS Help Centre</h1><p class="mt-1 text-sm text-slate-500">Answers to common questions about DLT SMS through MSG91.</p></div>
        <a href="{{ route('gym.help.tutorials') }}" class="rounded-lg border border-slate-300 bg-white px-4 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50">Tutorial Videos</a>
    </x-slot:header>
    <section class="divide-y divide-slate-100 rounded-xl border border-slate-200 bg-white">
        @foreach ($faqs as $question => $answer)
            <details class="group p-5"><summary class="cursor-pointer font-medium text-slate-900">{{ $question }}</summary><p class="mt-2 text-sm text-slate-600">{{ $answer }}</p></details>
        @endforeach
    </section>
</x-layouts.admin>
