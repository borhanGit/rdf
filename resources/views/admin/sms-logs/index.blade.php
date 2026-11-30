@extends('layouts.admin')

@section('admin-content')
<div class="space-y-5">
    <div class="flex items-center justify-between">
        <div>
            <h1 class="text-xl font-bold tracking-tight dark:text-white">SMS Due Reminders</h1>
            <p class="text-sm text-slate-400 mt-1">Delivery log and reminders that never went out.</p>
        </div>
    </div>

    {{-- Tabs --}}
    <div class="flex gap-2">
        <a href="{{ route('admin.sms-logs.index', ['tab' => 'log']) }}"
            class="px-4 py-2 rounded-xl text-sm font-bold transition-all {{ $tab === 'log' ? 'bg-orange-500 text-white shadow-lg shadow-orange-500/20' : 'bg-white border border-slate-100 text-slate-500 hover:bg-slate-50 dark:bg-[#1C2434] dark:border-slate-700/50 dark:text-slate-400' }}">
            Send Log <span class="opacity-70">({{ $logs->total() }})</span>
        </a>
        <a href="{{ route('admin.sms-logs.index', ['tab' => 'not-sent']) }}"
            class="px-4 py-2 rounded-xl text-sm font-bold transition-all {{ $tab === 'not-sent' ? 'bg-orange-500 text-white shadow-lg shadow-orange-500/20' : 'bg-white border border-slate-100 text-slate-500 hover:bg-slate-50 dark:bg-[#1C2434] dark:border-slate-700/50 dark:text-slate-400' }}">
            Not Sent @if($failed)<span class="opacity-70">({{ $failed->total() }})</span>@endif
        </a>
    </div>

    @if($tab === 'log')
        {{-- Filters --}}
        <form method="GET" action="{{ route('admin.sms-logs.index') }}" class="flex flex-wrap gap-2">
            <input type="hidden" name="tab" value="log">
            <input type="text" name="q" value="{{ $q }}" placeholder="Search phone or customer name..."
                class="flex-1 max-w-sm border border-slate-200 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200 dark:placeholder-slate-500 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-orange-500/40">
            <select name="status" class="border border-slate-200 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200 rounded-lg px-3 py-2 text-sm">
                <option value="">All statuses</option>
                <option value="sent" @selected($status === 'sent')>Sent</option>
                <option value="failed" @selected($status === 'failed')>Failed</option>
                <option value="queued" @selected($status === 'queued')>Queued</option>
            </select>
            <button class="text-white bg-orange-500 hover:bg-orange-600 px-4 py-2 text-sm font-bold rounded-lg transition-all">Filter</button>
        </form>

        <div class="bg-white rounded-2xl shadow-sm border border-slate-100 overflow-hidden dark:bg-[#1C2434] dark:border-slate-700/50">
            <div class="overflow-x-auto">
                <table class="w-full text-left">
                    <thead>
                        <tr class="bg-slate-50/50 dark:bg-slate-800/50">
                            <th class="px-6 py-4 text-[10px] font-bold text-slate-400 uppercase tracking-widest">Customer</th>
                            <th class="px-6 py-4 text-[10px] font-bold text-slate-400 uppercase tracking-widest">Phone</th>
                            <th class="px-6 py-4 text-[10px] font-bold text-slate-400 uppercase tracking-widest">Message</th>
                            <th class="px-6 py-4 text-[10px] font-bold text-slate-400 uppercase tracking-widest">Due</th>
                            <th class="px-6 py-4 text-[10px] font-bold text-slate-400 uppercase tracking-widest">Status</th>
                            <th class="px-6 py-4 text-[10px] font-bold text-slate-400 uppercase tracking-widest">Seg.</th>
                            <th class="px-6 py-4 text-[10px] font-bold text-slate-400 uppercase tracking-widest">Sent at</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-50 dark:divide-slate-700/50">
                        @forelse ($logs as $log)
                            <tr class="hover:bg-slate-50/50 transition-colors dark:hover:bg-slate-800/30">
                                <td class="px-6 py-4">
                                    @if($log->customer)
                                        @can('view_customers')
                                            <a href="{{ route('admin.customers.show', $log->customer->id) }}" class="text-sm font-bold text-slate-700 hover:underline dark:text-slate-200">{{ $log->customer->name }}</a>
                                        @else
                                            <span class="text-sm font-bold text-slate-700 dark:text-slate-200">{{ $log->customer->name }}</span>
                                        @endcan
                                    @else
                                        <span class="text-sm text-slate-400">—</span>
                                    @endif
                                </td>
                                <td class="px-6 py-4 text-sm text-slate-500 dark:text-slate-400">{{ $log->phone }}</td>
                                <td class="px-6 py-4 max-w-xs">
                                    <p class="text-xs text-slate-500 dark:text-slate-400 truncate" title="{{ $log->message }}">{{ $log->message }}</p>
                                    @if($log->error)
                                        <p class="text-xs text-red-500 mt-0.5 truncate" title="{{ $log->error }}">{{ $log->error }}</p>
                                    @endif
                                </td>
                                <td class="px-6 py-4 text-sm font-bold text-slate-700 dark:text-slate-200">{{ format_price_whole($log->total_due) }}</td>
                                <td class="px-6 py-4">
                                    <span class="px-2.5 py-1 rounded-full text-[10px] font-bold uppercase tracking-wider {{ $log->status === 'sent' ? 'bg-emerald-100 text-emerald-700' : ($log->status === 'failed' ? 'bg-red-100 text-red-700' : 'bg-amber-100 text-amber-700') }} dark:bg-slate-800 dark:text-slate-400">{{ $log->status }}</span>
                                    <span class="ml-1.5 text-[10px] text-slate-400">{{ $log->driver }}</span>
                                </td>
                                <td class="px-6 py-4 text-sm text-slate-500 dark:text-slate-400">{{ $log->segments }}</td>
                                <td class="px-6 py-4 text-sm text-slate-500 dark:text-slate-400">{{ ($log->sent_at ?? $log->created_at)->format('d M Y, h:i A') }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="px-6 py-10 text-center text-sm text-slate-400">No SMS have been sent yet.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            @if($logs->hasPages())
                <div class="px-6 py-4 bg-slate-50 border-t border-slate-100 dark:bg-slate-800/50 dark:border-slate-700/50">
                    {{ $logs->links() }}
                </div>
            @endif
        </div>
    @else
        {{-- Failed sends --}}
        <div class="bg-white rounded-2xl shadow-sm border border-slate-100 overflow-hidden dark:bg-[#1C2434] dark:border-slate-700/50">
            <div class="px-6 py-4 border-b border-slate-50 dark:border-slate-700/50 flex items-center justify-between">
                <h3 class="font-bold text-slate-800 dark:text-white">Failed sends</h3>
                <span class="text-xs text-slate-400">The gateway rejected these — check the number, balance or API key.</span>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-left">
                    <thead>
                        <tr class="bg-slate-50/50 dark:bg-slate-800/50">
                            <th class="px-6 py-4 text-[10px] font-bold text-slate-400 uppercase tracking-widest">Customer</th>
                            <th class="px-6 py-4 text-[10px] font-bold text-slate-400 uppercase tracking-widest">Phone</th>
                            <th class="px-6 py-4 text-[10px] font-bold text-slate-400 uppercase tracking-widest">Error</th>
                            <th class="px-6 py-4 text-[10px] font-bold text-slate-400 uppercase tracking-widest">Attempted</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-50 dark:divide-slate-700/50">
                        @forelse (($failed ?? collect()) as $row)
                            <tr class="hover:bg-slate-50/50 transition-colors dark:hover:bg-slate-800/30">
                                <td class="px-6 py-4 text-sm font-bold text-slate-700 dark:text-slate-200">{{ $row->customer?->name ?? '—' }}</td>
                                <td class="px-6 py-4 text-sm text-slate-500 dark:text-slate-400">{{ $row->phone }}</td>
                                <td class="px-6 py-4 text-xs text-red-500 max-w-md">{{ $row->error ?: 'No error recorded' }}</td>
                                <td class="px-6 py-4 text-sm text-slate-500 dark:text-slate-400">{{ $row->created_at->format('d M Y, h:i A') }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="4" class="px-6 py-8 text-center text-sm text-slate-400">No failed sends — good sign.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            @if($failed !== null && $failed->hasPages())
                <div class="px-6 py-4 bg-slate-50 border-t border-slate-100 dark:bg-slate-800/50 dark:border-slate-700/50">
                    {{ $failed->links() }}
                </div>
            @endif
        </div>

        {{-- Never attempted --}}
        <div class="bg-white rounded-2xl shadow-sm border border-slate-100 overflow-hidden dark:bg-[#1C2434] dark:border-slate-700/50">
            <div class="px-6 py-4 border-b border-slate-50 dark:border-slate-700/50 flex items-center justify-between">
                <h3 class="font-bold text-slate-800 dark:text-white">Never attempted</h3>
                <span class="text-xs text-slate-400">Due customers with reminders on, a phone number, and no SMS history (max 100 shown).</span>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-left">
                    <thead>
                        <tr class="bg-slate-50/50 dark:bg-slate-800/50">
                            <th class="px-6 py-4 text-[10px] font-bold text-slate-400 uppercase tracking-widest">Customer</th>
                            <th class="px-6 py-4 text-[10px] font-bold text-slate-400 uppercase tracking-widest">Phone</th>
                            <th class="px-6 py-4 text-[10px] font-bold text-slate-400 uppercase tracking-widest">Due</th>
                            <th class="px-6 py-4 text-[10px] font-bold text-slate-400 uppercase tracking-widest">Number check</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-50 dark:divide-slate-700/50">
                        @forelse ($notAttempted as $item)
                            <tr class="hover:bg-slate-50/50 transition-colors dark:hover:bg-slate-800/30">
                                <td class="px-6 py-4">
                                    @can('view_customers')
                                        <a href="{{ route('admin.customers.show', $item['customer']->id) }}" class="text-sm font-bold text-slate-700 hover:underline dark:text-slate-200">{{ $item['customer']->name }}</a>
                                    @else
                                        <span class="text-sm font-bold text-slate-700 dark:text-slate-200">{{ $item['customer']->name }}</span>
                                    @endcan
                                </td>
                                <td class="px-6 py-4 text-sm text-slate-500 dark:text-slate-400">{{ $item['customer']->phone }}</td>
                                <td class="px-6 py-4 text-sm font-bold text-slate-700 dark:text-slate-200">{{ format_price_whole($item['total_due']) }}</td>
                                <td class="px-6 py-4">
                                    @if(app(\App\Services\SmsService::class)->normalizePhone($item['customer']->phone) !== null)
                                        <span class="px-2.5 py-1 rounded-full text-[10px] font-bold uppercase tracking-wider bg-emerald-100 text-emerald-700">valid</span>
                                    @else
                                        <span class="px-2.5 py-1 rounded-full text-[10px] font-bold uppercase tracking-wider bg-amber-100 text-amber-700">invalid number</span>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="4" class="px-6 py-8 text-center text-sm text-slate-400">Every eligible due customer has an SMS attempt on record.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    @endif
</div>
@endsection
