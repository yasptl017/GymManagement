{{-- A table of class bookings. Needs $bookings (paginator) and $columns (heading => fn (ClassBooking): string). --}}
<div class="overflow-x-auto">
    <table class="w-full text-left text-sm">
        <thead class="bg-slate-50 text-xs font-medium tracking-wide text-slate-500 uppercase">
            <tr>
                @foreach (array_keys($columns) as $heading)
                    <th scope="col" class="px-4 py-3">{{ $heading }}</th>
                @endforeach
            </tr>
        </thead>
        <tbody class="divide-y divide-slate-100">
            @forelse ($bookings as $booking)
                <tr class="hover:bg-slate-50">
                    @foreach ($columns as $cell)
                        <td @class(['px-4 py-3 text-slate-700', 'font-medium text-slate-900' => $loop->first])>{{ $cell($booking) }}</td>
                    @endforeach
                </tr>
            @empty
                <tr><td colspan="{{ count($columns) }}" class="px-4 py-12 text-center text-sm text-slate-500">No Customer Found</td></tr>
            @endforelse
        </tbody>
    </table>
</div>
<div class="flex items-center justify-between border-t border-slate-200 px-5 py-3 text-sm text-slate-500">
    <span>Total : {{ $bookings->total() }}</span>
    @if ($bookings->hasPages())
        {{ $bookings->links() }}
    @endif
</div>
