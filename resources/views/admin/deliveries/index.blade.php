@extends('admin.layouts.app')

@section('title', 'Deliveries')
@section('header', 'Deliveries')

@section('content')
<div>
    <div class="page-header animate-in">
        <div class="page-header-content flex flex-col gap-5 lg:flex-row lg:items-end lg:justify-between">
            <div>
                <p class="mb-2 text-xs font-semibold uppercase tracking-[0.18em] text-white/55">Dispatch</p>
                <h1 class="heading-serif mb-1 text-3xl font-semibold text-white">Deliveries</h1>
                <p class="text-[var(--color-sage-light)]">Track incoming delivery orders and keep assignments moving.</p>
            </div>
            <a href="{{ route('admin.delivery-windows.index') }}" class="btn btn-secondary justify-center border-white/20 bg-white/10 text-white hover:bg-white/20">Manage delivery windows</a>
        </div>
    </div>

    <div class="search-filter-bar animate-in animate-delay-1">
        <form method="GET" action="{{ route('admin.deliveries.index') }}" class="flex flex-col gap-3 sm:flex-row sm:items-end">
            <div class="flex-1">
                <label class="form-label" for="delivery_window_id">Delivery window</label>
                <select id="delivery_window_id" name="delivery_window_id" class="form-select">
                    <option value="">All delivery windows</option>
                    @foreach($deliveryWindows as $deliveryWindow)
                        <option value="{{ $deliveryWindow->id }}" @selected((string) request('delivery_window_id') === (string) $deliveryWindow->id)>{{ $deliveryWindow->displayLabel() }}</option>
                    @endforeach
                </select>
            </div>
            <div class="flex gap-2">
                @if(request()->filled('delivery_window_id'))
                    <a href="{{ route('admin.deliveries.index') }}" class="btn btn-secondary flex-1 justify-center sm:flex-none">Clear</a>
                @endif
                <button type="submit" class="btn btn-primary btn-forest flex-1 justify-center sm:flex-none">Apply filter</button>
            </div>
        </form>
    </div>

    <div class="users-table-container animate-in animate-delay-1">
        <div class="overflow-x-auto">
        <table class="users-table min-w-[980px]">
            <thead>
                <tr>
                    <th>Delivery window</th>
                    <th>Assigned to</th>
                    <th>Customer</th>
                    <th>Order number</th>
                    <th>Order category</th>
                    <th>Payment status</th>
                </tr>
            </thead>
            <tbody>
                @forelse($deliveries as $delivery)
                    @php
                        $order = $delivery->order;
                        $paymentStatus = $order?->paymentStatusLabel() ?? 'Unpaid';
                        $paymentColors = match($paymentStatus) {
                            'Paid' => ['bg' => 'rgba(76, 175, 80, 0.14)', 'text' => '#28733b'],
                            'Partially paid' => ['bg' => 'rgba(196, 112, 79, 0.14)', 'text' => 'var(--color-terracotta)'],
                            'Pending' => ['bg' => 'rgba(255, 193, 7, 0.16)', 'text' => '#8a6800'],
                            default => ['bg' => 'var(--color-cream-dark)', 'text' => 'var(--color-ink-light)'],
                        };
                    @endphp
                    <tr
                        class="cursor-pointer focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-inset focus-visible:ring-[var(--color-sage)]"
                        role="link"
                        tabindex="0"
                        aria-label="Open delivery for order {{ $order?->number ?? $order?->id }}"
                        onclick="window.location.href='{{ route('admin.deliveries.edit', $delivery) }}'"
                        onkeydown="if (event.key === 'Enter' || event.key === ' ') { event.preventDefault(); window.location.href='{{ route('admin.deliveries.edit', $delivery) }}'; }"
                    >
                        <td>
                            <div class="user-name">{{ $delivery->delivery_date->format('D, M j') }}</div>
                            <span class="user-meta tabular-nums">{{ $delivery->window_start_at->format('g:i A') }} – {{ $delivery->window_end_at->format('g:i A') }}</span>
                        </td>
                        <td>
                            @if($delivery->assignedDriver)
                                <div class="flex items-center gap-3">
                                    <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full bg-[var(--color-sage-light)] text-xs font-semibold text-[var(--color-forest)]">{{ strtoupper(substr($delivery->assignedDriver->firstname, 0, 1).substr($delivery->assignedDriver->lastname, 0, 1)) }}</span>
                                    <span class="user-name">{{ $delivery->assignedDriver->full_name }}</span>
                                </div>
                            @else
                                <span class="inline-flex items-center gap-2 text-sm font-medium text-[var(--color-terracotta)]"><span class="h-2 w-2 rounded-full bg-current"></span>Unassigned</span>
                            @endif
                        </td>
                        <td>
                            <div class="user-name">{{ $order?->customer?->name ?: 'Guest / walk-in' }}</div>
                            @if($order?->customer?->phone)<span class="user-meta">{{ $order->customer->phone }}</span>@endif
                        </td>
                        <td>
                            <div class="user-name">#{{ $order?->number ?? $order?->id ?? '—' }}</div>
                            <span class="user-meta">Placed {{ ($order?->placed_at ?? $order?->created_at)?->format('M j, g:i A') }}</span>
                        </td>
                        <td><span class="role-badge user">{{ $order?->categoryLabel() ?? 'Delivery' }}</span></td>
                        <td>
                            <span class="inline-flex rounded-full px-3 py-1 text-xs font-semibold" style="background: {{ $paymentColors['bg'] }}; color: {{ $paymentColors['text'] }};">{{ $paymentStatus }}</span>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6">
                            <div class="empty-state">
                                <div class="empty-state-icon"><svg class="h-8 w-8" aria-hidden="true" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M9 17a2 2 0 11-4 0 2 2 0 014 0zm10 0a2 2 0 11-4 0 2 2 0 014 0zM13 16V6a1 1 0 00-1-1H4v11h9zm0 0h2m-2 0h-2m4 0h4V9h-4v7z"></path></svg></div>
                                <h3 class="empty-state-title">No deliveries found</h3>
                                <p class="empty-state-text">{{ request()->filled('delivery_window_id') ? 'Try another delivery window or clear the filter.' : 'Delivery orders will appear here as soon as they are placed.' }}</p>
                            </div>
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
        </div>
    </div>

    @if($deliveries->hasPages())
        <div class="pagination-wrapper animate-in animate-delay-2">{{ $deliveries->links('admin.partials.pagination') }}</div>
    @endif
</div>
@endsection
