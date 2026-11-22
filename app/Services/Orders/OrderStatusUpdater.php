<?php

namespace App\Services\Orders;

use App\Models\Order;
use App\Models\User;
use App\Services\Push\CustomerPushNotifier;
use App\Services\Rewards\RewardService;

class OrderStatusUpdater
{
    public function __construct(
        private readonly RewardService $rewards,
        private readonly CustomerPushNotifier $customerPushNotifier,
    ) {}

    public function update(Order $order, int $statusId, ?User $actor = null): void
    {
        $oldStatusName = $order->status?->name;
        $oldStatusId = $order->status_id;

        $order->update(['status_id' => $statusId]);
        $order->refresh()->load('status');

        $this->rewards->recordEligibleOrderRewards($order);

        if ($oldStatusName !== 'cancelled' && $order->status?->name === 'cancelled') {
            $this->rewards->reverseOrder($order, 'order_cancelled', $actor);
        }

        if ((int) $oldStatusId !== (int) $order->status_id) {
            $this->customerPushNotifier->orderStatusUpdated($order);
        }
    }
}
