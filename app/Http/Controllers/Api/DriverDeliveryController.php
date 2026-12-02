<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Delivery;
use App\Models\DeliveryWindow;
use App\Models\Order;
use App\Models\Payment;
use App\Models\Role;
use App\Models\User;
use App\Services\Orders\OrderStatusUpdater;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use OpenApi\Attributes as OA;

class DriverDeliveryController extends Controller
{
    #[OA\Get(
        path: '/driver/team',
        summary: 'List driver teammates',
        description: 'Driver-role users, for the drivers app Team tab. Unlike /users/{role}, staff and drivers can both call this.',
        tags: ['Delivery'],
        security: [['bearerAuth' => []]],
        responses: [
            new OA\Response(response: 200, description: 'Driver-role users', content: new OA\JsonContent(type: 'array', items: new OA\Items(ref: '#/components/schemas/User'))),
            new OA\Response(response: 401, description: 'Unauthenticated'),
            new OA\Response(response: 403, description: 'Staff or driver access required'),
        ]
    )]
    public function team(): JsonResponse
    {
        $drivers = User::query()->where('role_id', Role::DRIVER_ID)
            ->with('role')
            ->orderBy('firstname')->orderBy('lastname')
            ->get();

        return response()->json($drivers);
    }

    #[OA\Get(
        path: '/delivery-windows/{deliveryWindow}/orders',
        summary: 'List orders attached to a delivery window',
        description: 'Staff see all orders in the window. Drivers see unassigned customer deliveries and deliveries assigned to themselves.',
        tags: ['Delivery'],
        security: [['bearerAuth' => []]],
        parameters: [
            new OA\Parameter(name: 'deliveryWindow', in: 'path', required: true, schema: new OA\Schema(type: 'integer')),
            new OA\Parameter(name: 'date', in: 'query', required: false, description: 'Filter by delivery date', schema: new OA\Schema(type: 'string', format: 'date')),
        ],
        responses: [
            new OA\Response(response: 200, description: 'Orders attached to the delivery window'),
            new OA\Response(response: 401, description: 'Unauthenticated'),
            new OA\Response(response: 403, description: 'Staff or driver access required'),
            new OA\Response(response: 404, description: 'Delivery window not found'),
        ]
    )]
    public function windowOrders(Request $request, DeliveryWindow $deliveryWindow): JsonResponse
    {
        $validated = $request->validate(['date' => ['sometimes', 'date_format:Y-m-d']]);
        $query = $deliveryWindow->orders()
            ->with(['customer', 'status', 'delivery.deliveryWindow', 'orderItems.item', 'orderItems.orderItemOptions.optionValue.option', 'payments']);

        if (isset($validated['date'])) {
            $query->whereDate('deliveries.delivery_date', $validated['date']);
        }

        if ($request->user()->role_id === Role::DRIVER_ID) {
            $driverId = $request->user()->id;
            $query->where('orders.is_delivery', true)
                ->whereIn('orders.source', ['guest-web', 'web-customer'])
                ->whereHas('delivery', function (Builder $delivery) use ($driverId): void {
                    $delivery->where(function (Builder $visible) use ($driverId): void {
                        $visible->where('assigned_driver_id', $driverId)
                            ->orWhere(fn (Builder $available) => $this->available($available));
                    });
                });
        }

        $orders = $query->orderBy('deliveries.window_start_at')->orderBy('orders.id')->get();
        $orders->each(fn (Order $order) => $order->makeHidden('pivot'));

        return response()->json(['orders' => $orders]);
    }

    #[OA\Get(path: '/driver/delivery-windows', summary: 'List staff and driver delivery runs', tags: ['Delivery'], security: [['bearerAuth' => []]], parameters: [new OA\Parameter(name: 'date', in: 'query', required: false, description: 'Delivery date (defaults to today)', schema: new OA\Schema(type: 'string', format: 'date'))], responses: [new OA\Response(response: 200, description: 'Windows with available or assigned customer deliveries'), new OA\Response(response: 401, description: 'Unauthenticated'), new OA\Response(response: 403, description: 'Staff or driver access required')])]
    public function windows(Request $request): JsonResponse
    {
        $date = $this->date($request);
        $driverId = $request->user()->id;

        $deliveries = $this->customerDeliveries()
            ->with('deliveryWindow')
            ->whereDate('delivery_date', $date)
            ->where(function (Builder $query) use ($driverId): void {
                $query->where('assigned_driver_id', $driverId)
                    ->orWhere(fn (Builder $available) => $this->available($available));
            })
            ->get();

        $windows = $deliveries->groupBy('delivery_window_id')->map(function ($run) use ($date, $driverId): array {
            $window = $run->first()->deliveryWindow;

            return [
                'delivery_window_id' => $window->id,
                'delivery_date' => $date,
                'start_time' => $window->start_time,
                'end_time' => $window->end_time,
                'branch_id' => $window->branch_id,
                'notes' => $window->notes,
                'available_count' => $run->filter(fn (Delivery $delivery) => $delivery->assigned_driver_id === null)->count(),
                'my_count' => $run->filter(fn (Delivery $delivery) => (int) $delivery->assigned_driver_id === $driverId)->count(),
            ];
        })->sortBy('start_time')->values();

        return response()->json(['delivery_windows' => $windows]);
    }

    #[OA\Get(path: '/driver/deliveries', summary: 'List available or assigned customer deliveries', tags: ['Delivery'], security: [['bearerAuth' => []]], parameters: [new OA\Parameter(name: 'date', in: 'query', required: false, description: 'Delivery date (defaults to today)', schema: new OA\Schema(type: 'string', format: 'date')), new OA\Parameter(name: 'scope', in: 'query', required: false, description: 'available or mine', schema: new OA\Schema(type: 'string', enum: ['available', 'mine']))], responses: [new OA\Response(response: 200, description: 'Delivery details'), new OA\Response(response: 401, description: 'Unauthenticated'), new OA\Response(response: 403, description: 'Staff or driver access required')])]
    public function index(Request $request): JsonResponse
    {
        $validated = $request->validate(['scope' => ['sometimes', 'in:available,mine']]);
        $scope = $validated['scope'] ?? 'available';
        $query = $this->customerDeliveries()
            ->with($this->relations())
            ->whereDate('delivery_date', $this->date($request));

        if ($scope === 'mine') {
            $query->where('assigned_driver_id', $request->user()->id);
        } else {
            $this->available($query);
        }

        return response()->json(['deliveries' => $query->orderBy('window_start_at')->orderBy('id')->get()]);
    }

    #[OA\Get(path: '/driver/deliveries/{delivery}', summary: 'Show an available or assigned delivery', tags: ['Delivery'], security: [['bearerAuth' => []]], parameters: [new OA\Parameter(name: 'delivery', in: 'path', required: true, schema: new OA\Schema(type: 'integer'))], responses: [new OA\Response(response: 200, description: 'Delivery details'), new OA\Response(response: 404, description: 'Delivery not accessible')])]
    public function show(Request $request, Delivery $delivery): JsonResponse
    {
        $this->assertVisible($delivery, $request->user()->id);

        return response()->json($delivery->load($this->relations()));
    }

    #[OA\Post(path: '/driver/delivery-windows/{deliveryWindow}/claim', summary: 'Claim unassigned customer deliveries in a dated run', tags: ['Delivery'], security: [['bearerAuth' => []]], parameters: [new OA\Parameter(name: 'deliveryWindow', in: 'path', required: true, schema: new OA\Schema(type: 'integer'))], requestBody: new OA\RequestBody(required: true, content: new OA\JsonContent(required: ['delivery_date'], properties: [new OA\Property(property: 'delivery_date', type: 'string', format: 'date')])), responses: [new OA\Response(response: 200, description: 'Claimed deliveries'), new OA\Response(response: 409, description: 'No unassigned deliveries remain'), new OA\Response(response: 422, description: 'Invalid date')])]
    public function claim(Request $request, DeliveryWindow $deliveryWindow): JsonResponse
    {
        $validated = $request->validate(['delivery_date' => ['required', 'date_format:Y-m-d']]);
        $date = $validated['delivery_date'];
        if ($date < $this->today()) {
            throw ValidationException::withMessages(['delivery_date' => 'Past delivery runs cannot be claimed.']);
        }

        $claimed = DB::transaction(function () use ($deliveryWindow, $date, $request): int {
            DeliveryWindow::query()->whereKey($deliveryWindow->id)->lockForUpdate()->firstOrFail();
            $ids = $this->customerDeliveries()
                ->where('delivery_window_id', $deliveryWindow->id)
                ->whereDate('delivery_date', $date)
                ->where(fn (Builder $query) => $this->available($query))
                ->pluck('id');

            if ($ids->isEmpty()) {
                return 0;
            }

            return Delivery::query()->whereIn('id', $ids)
                ->whereNull('assigned_driver_id')
                ->where('status', 'pending')
                ->update(['assigned_driver_id' => $request->user()->id, 'status' => 'assigned']);
        });

        if ($claimed === 0) {
            return response()->json(['message' => 'No unassigned customer deliveries remain in this run.'], 409);
        }

        return response()->json(['claimed_count' => $claimed]);
    }

    #[OA\Patch(path: '/driver/deliveries/{delivery}/status', summary: 'Update the order status of an assigned delivery', tags: ['Delivery'], security: [['bearerAuth' => []]], parameters: [new OA\Parameter(name: 'delivery', in: 'path', required: true, schema: new OA\Schema(type: 'integer'))], requestBody: new OA\RequestBody(required: true, content: new OA\JsonContent(required: ['status_id'], properties: [new OA\Property(property: 'status_id', type: 'integer')])), responses: [new OA\Response(response: 200, description: 'Updated delivery'), new OA\Response(response: 404, description: 'Delivery not assigned to user'), new OA\Response(response: 422, description: 'Invalid status')])]
    public function updateStatus(Request $request, Delivery $delivery, OrderStatusUpdater $updater): JsonResponse
    {
        $validated = $request->validate(['status_id' => ['required', 'integer', 'exists:statuses,id']]);

        DB::transaction(function () use ($delivery, $request, $validated, $updater): void {
            $locked = $this->assignedDelivery($delivery->id, $request->user()->id);
            $order = Order::query()->whereKey($locked->order_id)->lockForUpdate()->firstOrFail();
            $updater->update($order, (int) $validated['status_id'], $request->user());

            if (in_array($order->status?->name, ['completed', 'delivered'], true)) {
                $locked->update(['status' => 'delivered']);
            } elseif ($order->status?->name === 'cancelled') {
                $locked->update(['status' => 'cancelled']);
            }
        });

        return response()->json($delivery->fresh()->load($this->relations()));
    }

    #[OA\Post(path: '/driver/deliveries/{delivery}/payments', summary: 'Record a payment received for an assigned delivery', tags: ['Delivery'], security: [['bearerAuth' => []]], parameters: [new OA\Parameter(name: 'delivery', in: 'path', required: true, schema: new OA\Schema(type: 'integer'))], requestBody: new OA\RequestBody(required: true, content: new OA\JsonContent(required: ['amount', 'method'], properties: [new OA\Property(property: 'amount', type: 'number'), new OA\Property(property: 'method', type: 'string', enum: ['cash', 'card', 'mobile', 'other']), new OA\Property(property: 'card_last_four', type: 'string', nullable: true)])), responses: [new OA\Response(response: 201, description: 'Completed payment'), new OA\Response(response: 404, description: 'Delivery not assigned to user'), new OA\Response(response: 422, description: 'Invalid payment or amount exceeds balance')])]
    public function storePayment(Request $request, Delivery $delivery): JsonResponse
    {
        $validated = $request->validate([
            'amount' => ['required', 'numeric', 'gt:0', 'decimal:0,2'],
            'method' => ['required', 'in:cash,card,mobile,other'],
            'card_last_four' => ['exclude_unless:method,card', 'required_if:method,card', 'digits:4'],
        ]);

        $payment = DB::transaction(function () use ($delivery, $request, $validated): Payment {
            $locked = $this->assignedDelivery($delivery->id, $request->user()->id);
            $order = Order::query()->whereKey($locked->order_id)->lockForUpdate()->firstOrFail();
            $paid = $order->payments()->whereIn('status', ['paid', 'completed'])->sum('amount');

            if ((int) round((float) $validated['amount'] * 100) > (int) round(((float) $order->total - (float) $paid) * 100)) {
                throw ValidationException::withMessages(['amount' => 'The amount exceeds the unpaid order balance.']);
            }

            return $order->payments()->create([
                'amount' => $validated['amount'],
                'method' => $validated['method'],
                'card_last_four' => $validated['card_last_four'] ?? null,
                'status' => 'completed',
                'type' => 'delivery',
            ]);
        });

        return response()->json($payment, 201);
    }

    private function customerDeliveries(): Builder
    {
        return Delivery::query()->whereHas('order', fn (Builder $query) => $query
            ->where('is_delivery', true)
            ->whereIn('source', ['guest-web', 'web-customer']));
    }

    private function available(Builder $query): Builder
    {
        return $query->whereNull('assigned_driver_id')
            ->where('status', 'pending')
            ->whereHas('order.status', fn (Builder $status) => $status->whereNotIn('name', ['completed', 'cancelled']));
    }

    private function assignedDelivery(int $deliveryId, int $driverId): Delivery
    {
        return $this->customerDeliveries()->whereKey($deliveryId)
            ->where('assigned_driver_id', $driverId)
            ->lockForUpdate()->firstOrFail();
    }

    private function assertVisible(Delivery $delivery, int $driverId): void
    {
        $query = $this->customerDeliveries()->whereKey($delivery->id)
            ->where(function (Builder $query) use ($driverId): void {
                $query->where('assigned_driver_id', $driverId)
                    ->orWhere(fn (Builder $available) => $this->available($available));
            });
        abort_unless($query->exists(), 404);
    }

    private function date(Request $request): string
    {
        $validated = $request->validate(['date' => ['sometimes', 'date_format:Y-m-d']]);

        return $validated['date'] ?? $this->today();
    }

    private function today(): string
    {
        return CarbonImmutable::now(config('delivery.timezone', 'America/Anguilla'))->toDateString();
    }

    private function relations(): array
    {
        return ['deliveryWindow', 'order.customer', 'order.status', 'order.orderItems.item', 'order.orderItems.orderItemOptions.optionValue.option', 'order.payments'];
    }
}
