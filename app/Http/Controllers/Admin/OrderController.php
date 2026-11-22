<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\Status;
use App\Services\Orders\OrderStatusUpdater;
use App\Services\Rewards\RewardService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class OrderController extends Controller
{
    public function index(Request $request): View
    {
        $query = Order::query()
            ->with(['customer', 'status', 'delivery'])
            ->when($request->filled('search'), function ($query) use ($request) {
                $search = trim((string) $request->input('search'));

                $query->where(function ($query) use ($search) {
                    $query->where('number', 'like', "%{$search}%")
                        ->orWhereHas('customer', function ($query) use ($search) {
                            $query->where('name', 'like', "%{$search}%")
                                ->orWhere('firstname', 'like', "%{$search}%")
                                ->orWhere('lastname', 'like', "%{$search}%")
                                ->orWhere('phone', 'like', "%{$search}%")
                                ->orWhere('email', 'like', "%{$search}%");
                        });
                });
            });

        $orders = $query->orderBy('created_at', 'desc')
            ->paginate(15)
            ->withQueryString();

        return view('admin.orders.index', compact('orders'));
    }

    public function show(Order $order): View
    {
        $order->load(['customer', 'status', 'delivery.deliveryWindow', 'delivery.assignedDriver', 'participants', 'mealDeals', 'orderItems.orderMealDeal', 'orderItems.participant', 'orderItems.item', 'orderItems.orderItemOptions.optionValue.option', 'payments']);
        $statuses = Status::query()->orderBy('id')->get();

        return view('admin.orders.show', compact('order', 'statuses'));
    }

    public function update(Request $request, Order $order, OrderStatusUpdater $orderStatusUpdater): RedirectResponse
    {
        $validated = $request->validate([
            'status_id' => 'required|exists:statuses,id',
        ]);

        $orderStatusUpdater->update($order, (int) $validated['status_id'], $request->user());

        return redirect()->route('admin.orders.show', $order)
            ->with('success', 'Order status updated successfully.');
    }

    public function destroy(Request $request, Order $order, RewardService $rewards): RedirectResponse
    {
        $rewards->reverseOrder($order, 'order_deleted', $request->user());

        $order->delete();

        return redirect()->route('admin.orders.index')
            ->with('success', 'Order deleted successfully.');
    }
}
