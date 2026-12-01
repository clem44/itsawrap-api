@extends('admin.layouts.app')

@section('title', 'Delivery · Order #' . ($delivery->order?->number ?? $delivery->order?->id))
@section('header', 'Delivery Details')

@php
    $order = $delivery->order;
    $paymentStatus = $order?->paymentStatusLabel() ?? 'Unpaid';
@endphp

@section('content')
<div class="animate-in">
    <div class="page-header mb-6">
        <div class="page-header-content flex flex-col gap-5 sm:flex-row sm:items-center sm:justify-between">
            <div class="flex items-center gap-4">
                <a href="{{ route('admin.deliveries.index') }}" class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full border border-white/15 bg-white/10 text-white/70 transition-colors hover:bg-white/20 hover:text-white" aria-label="Back to deliveries">
                    <svg class="h-5 w-5" aria-hidden="true" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"></path></svg>
                </a>
                <div>
                    <p class="mb-1 text-xs font-semibold uppercase tracking-[0.18em] text-white/55">Delivery order</p>
                    <h1 class="heading-serif text-3xl font-semibold text-white">Order #{{ $order?->number ?? $order?->id ?? '—' }}</h1>
                    <p class="mt-1 text-[var(--color-sage-light)]">Placed {{ ($order?->placed_at ?? $order?->created_at)?->format('M j, Y · g:i A') }}</p>
                </div>
            </div>
            <div class="flex flex-col gap-2 sm:flex-row">
                <a href="{{ route('admin.orders.show', $order) }}" class="btn btn-secondary justify-center border-white/20 bg-white/10 text-white hover:bg-white/20">View full order</a>
                <button type="submit" form="trash-delivery-form" class="btn justify-center border border-white/20 bg-red-700/70 text-white hover:bg-red-700">Trash delivery</button>
            </div>
        </div>
    </div>

    <form method="POST" action="{{ route('admin.deliveries.update', $delivery) }}">
        @csrf
        @method('PUT')
        <div class="grid grid-cols-1 gap-6 lg:grid-cols-3">
            <div class="space-y-6 lg:col-span-2">
                <section class="rounded-2xl border border-[var(--color-cream-dark)] bg-white p-5 shadow-sm sm:p-6" aria-labelledby="dispatch-heading">
                    <div class="mb-6 flex items-start justify-between gap-4">
                        <div>
                            <h2 id="dispatch-heading" class="heading-serif text-xl font-semibold text-[var(--color-ink)]">Dispatch</h2>
                            <p class="mt-1 text-sm text-[var(--color-ink-light)]">Assign a staff member or driver, window, and current delivery stage.</p>
                        </div>
                        <span class="role-badge user">{{ str_replace('_', ' ', ucfirst($delivery->status)) }}</span>
                    </div>
                    <div class="grid grid-cols-1 gap-5 md:grid-cols-2">
                        <div class="form-group">
                            <label class="form-label" for="assigned_driver_id">Assigned to</label>
                            <select id="assigned_driver_id" name="assigned_driver_id" class="form-select @error('assigned_driver_id') error @enderror">
                                <option value="">Unassigned</option>
                                @foreach($drivers as $driver)
                                    <option value="{{ $driver->id }}" @selected((int) old('assigned_driver_id', $delivery->assigned_driver_id) === $driver->id)>{{ $driver->full_name }}</option>
                                @endforeach
                            </select>
                            @error('assigned_driver_id')
                                <p class="error-message">{{ $message }}</p>
                            @enderror
                        </div>
                        <div class="form-group">
                            <label class="form-label" for="status">Delivery status</label>
                            <select id="status" name="status" class="form-select @error('status') error @enderror" required>
                                @foreach(['pending' => 'Pending', 'assigned' => 'Assigned', 'out_for_delivery' => 'Out for delivery', 'delivered' => 'Delivered', 'cancelled' => 'Cancelled'] as $value => $label)
                                    <option value="{{ $value }}" @selected(old('status', $delivery->status) === $value)>{{ $label }}</option>
                                @endforeach
                            </select>
                            @error('status')
                                <p class="error-message">{{ $message }}</p>
                            @enderror
                        </div>
                        <div class="form-group md:col-span-2">
                            <label class="form-label" for="delivery_window_id">Delivery window</label>
                            <select id="delivery_window_id" name="delivery_window_id" class="form-select @error('delivery_window_id') error @enderror" required>
                                @foreach($deliveryWindows as $deliveryWindow)
                                    <option value="{{ $deliveryWindow->id }}" @selected((int) old('delivery_window_id', $delivery->delivery_window_id) === $deliveryWindow->id)>{{ $deliveryWindow->displayLabel() }}</option>
                                @endforeach
                            </select>
                            @error('delivery_window_id')
                                <p class="error-message">{{ $message }}</p>
                            @enderror
                        </div>
                        <div class="form-group">
                            <label class="form-label" for="delivery_date">Delivery date</label>
                            <input id="delivery_date" name="delivery_date" type="date" value="{{ old('delivery_date', $delivery->delivery_date->toDateString()) }}" class="form-input @error('delivery_date') error @enderror" required>
                            @error('delivery_date')
                                <p class="error-message">{{ $message }}</p>
                            @enderror
                        </div>
                        <div class="form-group">
                            <label class="form-label" for="order_status_id">Order status</label>
                            <select id="order_status_id" name="order_status_id" class="form-select @error('order_status_id') error @enderror" required>
                                @foreach($statuses as $status)
                                    <option value="{{ $status->id }}" @selected((int) old('order_status_id', $order?->status_id) === $status->id)>{{ ucfirst($status->name) }}</option>
                                @endforeach
                            </select>
                            @error('order_status_id')
                                <p class="error-message">{{ $message }}</p>
                            @enderror
                        </div>
                    </div>
                </section>

                <section class="rounded-2xl border border-[var(--color-cream-dark)] bg-white p-5 shadow-sm sm:p-6" aria-labelledby="destination-heading">
                    <div class="mb-6"><h2 id="destination-heading" class="heading-serif text-xl font-semibold text-[var(--color-ink)]">Destination</h2><p class="mt-1 text-sm text-[var(--color-ink-light)]">Delivery address and drop-off notes.</p></div>
                    <div class="grid grid-cols-1 gap-5 md:grid-cols-2">
                        <div class="form-group md:col-span-2"><label class="form-label" for="address">Address</label><textarea id="address" name="address" rows="3" class="form-textarea @error('address') error @enderror" required>{{ old('address', $delivery->address) }}</textarea>@error('address')<p class="error-message">{{ $message }}</p>@enderror</div>
                        <div class="form-group"><label class="form-label" for="latitude">Latitude</label><input id="latitude" name="latitude" type="number" step="0.0000001" value="{{ old('latitude', $delivery->latitude) }}" class="form-input @error('latitude') error @enderror" required>@error('latitude')<p class="error-message">{{ $message }}</p>@enderror</div>
                        <div class="form-group"><label class="form-label" for="longitude">Longitude</label><input id="longitude" name="longitude" type="number" step="0.0000001" value="{{ old('longitude', $delivery->longitude) }}" class="form-input @error('longitude') error @enderror" required>@error('longitude')<p class="error-message">{{ $message }}</p>@enderror</div>
                        <div class="form-group md:col-span-2"><label class="form-label" for="delivery_instructions">Delivery instructions</label><textarea id="delivery_instructions" name="delivery_instructions" rows="3" class="form-textarea @error('delivery_instructions') error @enderror" placeholder="Gate code, landmarks, or contact instructions">{{ old('delivery_instructions', $delivery->delivery_instructions) }}</textarea>@error('delivery_instructions')<p class="error-message">{{ $message }}</p>@enderror</div>
                    </div>
                </section>

                <div class="flex flex-col-reverse gap-3 sm:flex-row sm:items-center sm:justify-between"><a href="{{ route('admin.deliveries.index') }}" class="btn btn-secondary justify-center">Cancel</a><button type="submit" class="btn btn-primary btn-forest justify-center sm:min-w-40">Save changes</button></div>
            </div>

            <aside class="space-y-6 lg:col-span-1">
                <section class="rounded-2xl border border-[var(--color-cream-dark)] bg-white p-5 shadow-sm" aria-labelledby="summary-heading">
                    <h2 id="summary-heading" class="heading-serif text-xl font-semibold text-[var(--color-ink)]">Order summary</h2>
                    <dl class="mt-5 space-y-4 text-sm">
                        <div class="flex items-start justify-between gap-4 border-b border-[var(--color-cream-dark)] pb-4"><dt class="text-[var(--color-ink-light)]">Customer</dt><dd class="text-right font-semibold text-[var(--color-ink)]">{{ $order?->customer?->name ?: 'Guest / walk-in' }}</dd></div>
                        <div class="flex items-start justify-between gap-4 border-b border-[var(--color-cream-dark)] pb-4"><dt class="text-[var(--color-ink-light)]">Category</dt><dd class="font-semibold text-[var(--color-ink)]">{{ $order?->categoryLabel() ?? 'Delivery' }}</dd></div>
                        <div class="flex items-start justify-between gap-4 border-b border-[var(--color-cream-dark)] pb-4"><dt class="text-[var(--color-ink-light)]">Payment</dt><dd class="font-semibold text-[var(--color-ink)]">{{ $paymentStatus }}</dd></div>
                        <div class="flex items-start justify-between gap-4"><dt class="text-[var(--color-ink-light)]">Total</dt><dd class="text-lg font-semibold tabular-nums text-[var(--color-ink)]">${{ number_format($order?->total ?? 0, 2) }}</dd></div>
                    </dl>
                </section>

                <section class="rounded-2xl border border-[var(--color-cream-dark)] bg-white p-5 shadow-sm" aria-labelledby="items-heading">
                    <div class="flex items-center justify-between gap-3"><h2 id="items-heading" class="heading-serif text-xl font-semibold text-[var(--color-ink)]">Items</h2><span class="text-sm text-[var(--color-ink-light)]">{{ $order?->orderItems->sum('quantity') ?? 0 }} total</span></div>
                    <div class="mt-4 divide-y divide-[var(--color-cream-dark)]">
                        @forelse($order?->orderItems ?? [] as $orderItem)
                            <div class="flex items-start justify-between gap-4 py-3 first:pt-0 last:pb-0"><div><p class="font-medium text-[var(--color-ink)]">{{ $orderItem->item?->name ?? 'Item unavailable' }}</p><p class="text-sm text-[var(--color-ink-light)]">Qty {{ $orderItem->quantity }}</p></div><span class="shrink-0 text-sm font-semibold tabular-nums text-[var(--color-ink)]">${{ number_format($orderItem->price * $orderItem->quantity, 2) }}</span></div>
                        @empty
                            <p class="py-3 text-sm text-[var(--color-ink-light)]">No line items are available for this order.</p>
                        @endforelse
                    </div>
                </section>
            </aside>
        </div>
    </form>
</div>

<form id="trash-delivery-form" method="POST" action="{{ route('admin.deliveries.destroy', $delivery) }}" onsubmit="return confirm('Trash this delivery? The order will remain, but it will no longer be marked as delivery.')">
    @csrf
    @method('DELETE')
</form>
@endsection
