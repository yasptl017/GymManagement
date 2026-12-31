@php
 $access=app(\App\Support\StaffAccess::class);
 $allowed=fn(string $operation): bool=>!$access->isStaff()||$access->has(\App\Support\AccountOptions::operationPermission($operation));
 $closed=$subscription->cancelled_at||$subscription->archived_at;
 $balance=max(0,(float)$subscription->total_price-(float)$subscription->paid_amount-(float)$subscription->written_off);
 $operations=['coupon'=>'Apply Coupon','payment'=>'Record Payment','refund'=>'Record Refund','write-off'=>'Write Off','freeze'=>'Freeze','extend'=>'Extend','transfer'=>'Transfer','upgrade'=>'Upgrade','downgrade'=>'Downgrade','bill-amount'=>'Edit Bill Amount','cancel'=>'Cancel Subscription','delete'=>'Delete Subscription','record-session'=>'Record Session'];
 $planPrice=(float)($subscription->account_data['plan_price']??$subscription->membershipPlan?->price??$subscription->total_price);
 $discount=(float)($subscription->account_data['discount']??max(0,$planPrice-(float)$subscription->total_price));
 $receiptNumber=fn($receipt)=>$receipt->data['receipt_no']??('REC-'.str_pad($receipt->id,6,'0',STR_PAD_LEFT));
 $button='rounded-lg border border-slate-300 bg-white px-4 py-2 text-sm font-medium hover:bg-slate-50';
@endphp
<x-layouts.admin :title="$subscription->invoice_number" :panel="\App\Support\AdminPanel::Gym">
 <x-slot:header><div><p class="mb-1 text-xs text-slate-500">Accounts / Subscription</p><h1 class="text-2xl font-semibold">{{ $subscription->invoice_number }} · {{ $subscription->member->customer_name }}</h1></div><div class="flex flex-wrap gap-2"><a href="{{ route('gym.accounts.registers.index','receipt-register') }}" class="{{ $button }}">Go to Receipt Register</a><form method="POST" action="{{ route('gym.accounts.subscriptions.share',$subscription) }}">@csrf<input type="hidden" name="channel" value="email"><button class="{{ $button }}">Email Receipt PDF</button></form><a href="{{ route('gym.accounts.subscriptions.receipt-pdf',$subscription) }}" target="_blank" rel="noopener" class="{{ $button }}">Download PDF</a><a href="{{ route('gym.accounts.subscriptions.invoice',$subscription) }}" target="_blank" rel="noopener" class="{{ $button }}">Print Receipt</a>@if($whatsappReady)<form method="POST" action="{{ route('gym.accounts.subscriptions.share',$subscription) }}">@csrf<input type="hidden" name="channel" value="whatsapp"><button class="{{ $button }}">Send PDF on Whatsapp</button></form>@endif @if($smsReady)<button type="button" data-dialog-open="share-sms" class="{{ $button }}">Send Direct SMS</button>@endif @if($whatsappUrl)<a href="{{ $whatsappUrl }}" target="_blank" rel="noopener" class="{{ $button }}">Send Whatsapp</a>@endif<a href="{{ route('gym.enquiries.follow-ups.index',$subscription->enquiry_id) }}" class="{{ $button }}">Add Follow Up</a></div></x-slot:header>
 @include('gym.fitness-center.partials.errors')
 <section class="rounded-xl border border-slate-200 bg-white p-5"><h2 class="text-lg font-semibold">{{ $subscription->plan_name }}</h2><p class="mt-2 text-sm text-slate-500">{{ $subscription->branch->name }} · {{ $subscription->start_date->format('d M Y') }} – {{ $subscription->end_date->format('d M Y') }}</p>
 <dl class="mt-5 grid grid-cols-2 gap-4 sm:grid-cols-4">@foreach(['Total Bill Amount'=>$subscription->total_price,'Paid Amount'=>$subscription->paid_amount,'Write Off'=>$subscription->written_off,'Balance Amount'=>number_format($balance,2)] as $label=>$value)<div><dt class="text-xs text-slate-500">{{ $label }}</dt><dd class="mt-1 text-lg font-semibold">{{ $value }}</dd></div>@endforeach</dl>
 @if($closed)<p class="mt-5 text-sm font-semibold text-rose-600">This subscription is {{ $subscription->archived_at?'deleted':'cancelled' }}. Its history is retained.</p>@else<div class="mt-5 flex flex-wrap gap-2">@foreach($operations as $operation=>$label)@if($allowed($operation))<button data-dialog-open="transaction-{{ $operation }}" class="rounded-lg border border-slate-300 px-4 py-2 text-sm font-medium">{{ $label }}</button>@endif @endforeach</div>@endif
 </section>
 <section class="overflow-hidden rounded-xl border border-slate-200 bg-white"><div class="overflow-x-auto"><table class="w-full text-left text-sm"><thead class="bg-slate-50 text-xs text-slate-500 uppercase"><tr>@foreach(['Membership','Start Date','End Date','Plan Price','Discount Amount','Net Sale Amount','Total Sale Amount','Total Paid Amount','Total Balance Amount','Payment Status'] as $h)<th class="p-3">{{ $h }}</th>@endforeach</tr></thead><tbody><tr>
  <td class="p-3 font-medium">{{ $subscription->plan_name }}</td><td class="p-3">{{ $subscription->start_date->format('d-m-y') }}</td><td class="p-3">{{ $subscription->end_date->format('d-m-y') }}</td><td class="p-3">{{ number_format($planPrice,2) }}</td><td class="p-3">{{ number_format($discount,2) }}</td><td class="p-3">{{ number_format((float)$subscription->total_price-(float)($subscription->account_data['tax_amount']??0),2) }}</td><td class="p-3">{{ $subscription->total_price }}</td><td class="p-3">{{ $subscription->paid_amount }}</td><td class="p-3">{{ number_format($balance,2) }}</td><td class="p-3">{{ $balance<=0?'Paid':((float)$subscription->paid_amount>0?'Partially Paid':'Unpaid') }}</td>
 </tr></tbody></table></div></section>
 @if(!$closed && (!$access->isStaff()||$access->has('subscriptions.edit')))
 <form method="POST" action="{{ route('gym.accounts.subscriptions.customer',$subscription) }}" class="rounded-xl border border-slate-200 bg-white p-5">@csrf @method('PUT')
  <div class="mb-4 flex flex-wrap items-baseline justify-between gap-2"><h2 class="font-semibold"><a href="{{ route('gym.members.show',$subscription->enquiry_id) }}" class="text-indigo-600 hover:underline">{{ $subscription->member->customer_name }}</a> <span class="text-sm font-normal text-slate-500">{{ $subscription->member->mobile }}</span></h2><p class="text-xs text-slate-500">Client Rep: {{ $subscription->member->clientRep?->name??'—' }} · Membership Added by: {{ $subscription->creator?->name??'—' }}</p></div>
  <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
   <x-form.input name="customer_email" label="Email" type="email" :value="$subscription->member->customer_email" placeholder="Enter Customer Email"/>
   <x-form.input name="date_of_birth" label="DOB" type="date" :value="$subscription->member->date_of_birth?->toDateString()"/>
   <x-form.input name="address_line_1" label="Street / Area" :value="$subscription->member->address_line_1" placeholder="Enter Customer Street/Address"/>
   <x-form.select name="bill_rep_id" label="Bill Rep" :options="$billReps" :value="$subscription->created_by" :placeholder="null" required/>
   <x-form.input name="invoice_date" label="Invoice Date" type="date" :value="$subscription->invoice_date?->toDateString()" required/>
   <fieldset class="flex flex-col gap-1.5"><legend class="mb-1.5 text-sm font-medium text-slate-700">Is IGST Bill</legend><div class="flex gap-4 text-sm"><label class="flex items-center gap-2"><input type="radio" name="igst" value="1" @checked($subscription->account_data['igst']??false)>Yes</label><label class="flex items-center gap-2"><input type="radio" name="igst" value="0" @checked(!($subscription->account_data['igst']??false))>No</label></div></fieldset>
   <x-form.textarea name="note" label="Note" :value="$subscription->account_data['note']??null" maxlength="300" placeholder="Enter notes (maximum 300 characters)" class="sm:col-span-2 lg:col-span-3"/>
  </div><button class="mt-4 rounded-lg bg-indigo-600 px-5 py-2 text-sm text-white">Save Bill Details</button>
 </form>
 @endif
 <section class="overflow-hidden rounded-xl border border-slate-200 bg-white"><h2 class="border-b border-slate-200 p-5 font-semibold">Receipts</h2><div class="overflow-x-auto"><table class="w-full text-left text-sm"><thead class="bg-slate-50 text-xs text-slate-500 uppercase"><tr>@foreach(['Receipt No.','Receipt Date','Mode','Type','Amount','Status','Notes','Added By','Action'] as $h)<th class="p-3">{{ $h }}</th>@endforeach</tr></thead><tbody class="divide-y divide-slate-100">
 @forelse($receipts as $receipt)<tr><td class="p-3">{{ $receiptNumber($receipt) }}</td><td class="p-3">{{ $receipt->paid_on->toDateString() }}</td><td class="p-3">{{ \App\Support\AccountOptions::PAYMENT_MODES[$receipt->payment_mode]??$receipt->payment_mode }}</td><td class="p-3">{{ ucfirst($receipt->kind) }}</td><td class="p-3">{{ $receipt->amount }}</td><td class="p-3">@if($receipt->voided_at)<span class="text-rose-600">Cancelled</span>@else Paid @endif</td><td class="p-3">{{ $receipt->note }}</td><td class="p-3">{{ $receipt->creator?->name }}</td><td class="p-3">@if(!$closed&&$receipt->kind==='payment'&&!$receipt->voided_at&&$allowed('payment'))<button data-dialog-open="receipt-{{ $receipt->id }}" class="mr-3 text-indigo-600">Edit</button>@endif<a href="{{ route('gym.accounts.receipts.print',$receipt) }}" target="_blank" rel="noopener" class="text-indigo-600">Print Receipt</a></td></tr>@empty<tr><td colspan="9" class="p-10 text-center text-slate-500">No payment receipts recorded.</td></tr>@endforelse
 </tbody></table></div></section>
 @if(!$closed && (!$access->isStaff()||$access->has('subscriptions.edit_amount')))
 <form method="POST" action="{{ route('gym.accounts.subscriptions.details',$subscription) }}" class="rounded-xl border border-slate-200 bg-white p-5">@csrf @method('PUT')
 <h2 class="mb-4 font-semibold">Billing Details</h2><div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
 <x-form.input name="tax_amount" label="Tax included in Total Sale Amount" type="number" min="0" step="0.01" :value="$subscription->account_data['tax_amount']??null"/>
 <x-form.input name="balance_due_date" label="Balance Due Date" type="date" :value="$subscription->account_data['balance_due_date']??null"/>
 <x-form.input name="sessions" label="Total Sessions" type="number" min="0" max="9999" :value="$subscription->account_data['sessions']??$subscription->membershipPlan?->session_count??0"/>
 @foreach(['is_trial'=>'Trial Subscription','is_course'=>'Course Order','is_recurring'=>'Recurring Payments'] as $key=>$label)<label class="flex items-center gap-2 text-sm"><input type="checkbox" name="{{ $key }}" value="1" @checked($subscription->account_data[$key]??false)>{{ $label }}</label>@endforeach
 <x-form.input name="next_payable_amount" label="Next Payable Amount" type="number" min="0.01" step="0.01" :value="$subscription->account_data['next_payable_amount']??null"/>
 <x-form.input name="next_payable_date" label="Next Payable Date" type="date" :value="$subscription->account_data['next_payable_date']??null"/>
 </div><button class="mt-4 rounded-lg bg-indigo-600 px-5 py-2 text-sm text-white">Save Billing Details</button></form>
 @endif
 @if($sessions->isNotEmpty())<section class="rounded-xl border border-slate-200 bg-white p-5"><h2 class="mb-4 font-semibold">Recorded Sessions</h2><div class="space-y-3">@foreach($sessions as $session)<div class="flex flex-wrap items-center justify-between gap-3 border-t border-slate-100 py-3 text-sm"><span>{{ $session->recorded_at->format('d M Y') }} · {{ $session->trainer?->name }} · {{ $session->attended?'Show':'No Show' }}</span>@if(!$access->isStaff()||$access->has('edit_session.enabled'))<form method="POST" action="{{ route('gym.accounts.sessions.destroy',$session) }}">@csrf @method('DELETE')<button data-confirm="Delete this recorded session?" class="text-rose-600">Delete Session</button></form>@endif</div>@endforeach</div></section>@endif
 @if(!$closed)
 @foreach($operations as $operation=>$label)
 @if($allowed($operation))
 <dialog id="transaction-{{ $operation }}" class="fixed inset-0 m-auto max-h-[90dvh] w-full max-w-2xl overflow-y-auto rounded-xl border border-slate-200 bg-white p-0 shadow-xl backdrop:bg-slate-900/50">
  <form method="POST" action="{{ route('gym.accounts.subscriptions.transaction',$subscription) }}">
   @csrf<input type="hidden" name="operation" value="{{ $operation }}"><input type="hidden" name="operation_token" value="{{ \Illuminate\Support\Str::uuid() }}">
   <div class="flex items-center justify-between border-b border-slate-200 p-5"><h2 class="text-lg font-semibold">{{ $label }}</h2><button type="button" data-dialog-close aria-label="Close" class="text-2xl">&times;</button></div>
   <div class="grid gap-4 p-5 sm:grid-cols-2">
    <x-form.input name="date" label="Date" type="date" :value="today()->toDateString()" required/>
    @if(in_array($operation,['payment','refund','write-off']))<x-form.input name="amount" label="Amount" type="number" min="0.01" step="0.01" required/>@endif
    @if($operation==='coupon')<x-form.input name="coupon_code" label="Coupon Code" required/>@endif
    @if(in_array($operation,['payment','refund']))<x-form.input name="receipt_tax" label="Tax included in this receipt" type="number" min="0" step="0.01" hint="Leave empty if the tax breakdown is not recorded."/><x-form.select name="payment_mode" label="Mode of Payment" :options="\App\Support\AccountOptions::PAYMENT_MODES" value="CH" required/>@endif
    @if(in_array($operation,['freeze','extend']))<x-form.input name="days" label="Number of Days" type="number" min="1" max="365" required/>@endif
    @if(in_array($operation,['freeze','extend','transfer']))<x-form.input name="fee" label="Fees" type="number" min="0" step="0.01" value="0"/>@endif
    @if($operation==='transfer')<x-form.select name="member_id" label="Transfer To" :options="$members->mapWithKeys(fn($m)=>[$m->id=>$m->customer_name])->all()" required/>@endif
    @if($operation==='bill-amount')<x-form.input name="new_price" label="New Bill Amount" type="number" min="0" step="0.01" :value="$subscription->total_price" required hint="It cannot be lower than the amount already paid or written off."/>@endif
    @if($operation==='cancel' && $receipts->where('kind','payment')->whereNull('voided_at')->isNotEmpty())<fieldset class="sm:col-span-2"><legend class="mb-2 text-sm font-medium text-slate-700">Receipts to cancel</legend><p class="mb-2 text-xs text-slate-500">Cancelling the subscription cancels the ticked receipts. Untick any receipt you wish to keep.</p><div class="divide-y divide-slate-100 rounded-lg border border-slate-200 text-sm">@foreach($receipts->where('kind','payment')->whereNull('voided_at') as $receipt)<label class="flex items-center gap-3 p-2"><input type="checkbox" name="receipt_ids[]" value="{{ $receipt->id }}" checked><span>{{ $receiptNumber($receipt) }} · {{ $receipt->amount }} · {{ $receipt->paid_on->format('d M Y') }} · {{ \App\Support\AccountOptions::PAYMENT_MODES[$receipt->payment_mode]??$receipt->payment_mode }}</span></label>@endforeach</div></fieldset>@endif
    @if(in_array($operation,['upgrade','downgrade']))<x-form.select name="plan_id" label="New Package" :options="$plans->pluck('name','id')->all()" required/><x-form.input name="new_price" label="New Total Price" type="number" min="0" step="0.01" required/>@endif
    @if($operation==='record-session')<x-form.select name="trainer_id" label="Trainer" :options="$trainers->pluck('name','id')->all()" required/><x-form.select name="attended" label="Client Show/No Show" :options="[1=>'Show',0=>'No Show']" :placeholder="null" required/><x-form.input name="activity" label="Activity"/>@endif
    <x-form.textarea name="note" label="Notes / Reason" :required="in_array($operation,['write-off','cancel','delete','refund','freeze','extend','downgrade'])" class="sm:col-span-2" maxlength="3000"/>
   </div><div class="flex justify-end gap-3 border-t border-slate-200 p-5"><button type="button" data-dialog-close class="rounded-lg border border-slate-300 px-4 py-2 text-sm">Close</button><button data-confirm="Confirm {{ strtolower($label) }}?" class="rounded-lg bg-indigo-600 px-5 py-2 text-sm font-semibold text-white">{{ $label }}</button></div>
  </form>
 </dialog>
 @endif
 @endforeach
 @if($smsReady)
 <dialog id="share-sms" class="fixed inset-0 m-auto w-full max-w-lg rounded-xl border border-slate-200 bg-white p-5 backdrop:bg-slate-900/50">
 <form method="POST" action="{{ route('gym.accounts.subscriptions.share',$subscription) }}" class="space-y-4">@csrf<input type="hidden" name="channel" value="sms">
  <h2 class="text-lg font-semibold">Send Direct SMS</h2>
  <x-form.input name="template_id" label="MSG91 Template ID" required maxlength="40" hint="The template gets name, plan, amount and link values."/>
  <div class="flex justify-end gap-3"><button type="button" data-dialog-close class="rounded-lg border border-slate-300 px-4 py-2 text-sm">Close</button><button class="rounded-lg bg-indigo-600 px-5 py-2 text-sm text-white">Send SMS</button></div>
 </form></dialog>
 @endif
 @foreach($receipts->where('kind','payment')->whereNull('voided_at') as $receipt)
 @if($allowed('payment'))
 <dialog id="receipt-{{ $receipt->id }}" class="fixed inset-0 m-auto w-full max-w-xl rounded-xl border border-slate-200 bg-white p-5 backdrop:bg-slate-900/50">
 <form method="POST" action="{{ route('gym.accounts.receipts.update',$receipt) }}" class="space-y-4">@csrf @method('PUT')
  <h2 class="text-lg font-semibold">Edit Receipt</h2>
  <x-form.input name="receipt_no" label="Receipt Number" :value="$receipt->data['receipt_no']??null" maxlength="40"/>
  <x-form.input name="date" label="Receipt Date" type="date" :value="$receipt->paid_on->toDateString()" required/>
  <x-form.input name="amount" label="Receipt Paid Amount" type="number" min="0.01" step="0.01" :value="$receipt->amount" required/>
  <x-form.select name="payment_mode" label="Mode of Payment" :options="\App\Support\AccountOptions::PAYMENT_MODES" :value="$receipt->payment_mode" required/>
  <x-form.select name="status" label="Payment Status" :options="['paid'=>'Paid','cancel'=>'Cancel']" value="paid" :placeholder="null" required/>
  <x-form.input name="note" label="Notes" :value="$receipt->note" placeholder="e.g. Cheque no./NEFT Transaction"/>
  <div class="flex justify-end gap-3"><button type="button" data-dialog-close class="rounded-lg border border-slate-300 px-4 py-2 text-sm">Close</button><button class="rounded-lg bg-indigo-600 px-5 py-2 text-sm text-white">Save</button></div>
 </form></dialog>
 @endif
 @endforeach
 @endif
</x-layouts.admin>
