<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Customer;
use App\Models\Item;
use App\Models\Order;
use App\Models\RewardLedgerEntry;
use App\Models\RewardProgram;
use App\Models\Status;
use App\Models\User;
use App\Services\Rewards\RewardService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

/**
 * `POST /api/orders/{order}/rewards/redeem` (staff/POS) — adds a reward to an
 * order that already exists, distinct from `CustomerOrderRewardRedemptionTest`
 * which covers redeeming inline on a brand-new `POST /api/me/orders`. Both
 * paths go through `RewardService::redeemReward()`, which is also where
 * `Order.is_reward` gets flipped — previously it was never set by either
 * endpoint (hardcoded `false` at order creation, never updated after), so an
 * order with a redeemed free item was indistinguishable from an ordinary one
 * by that column.
 */
class OrderRewardRedemptionTest extends TestCase
{
    use RefreshDatabase;

    public function test_redeeming_on_an_existing_order_marks_it_as_a_reward_order(): void
    {
        [$staff, $customer, $program, $wrap] = $this->scenario();
        $this->grantReward($customer, $program);
        $order = $this->existingOrder($customer);

        Sanctum::actingAs($staff);

        $this->postJson("/api/orders/{$order->id}/rewards/redeem", [
            'reward_program_id' => $program->id,
            'item_id' => $wrap->id,
        ])->assertCreated();

        $this->assertTrue((bool) $order->refresh()->is_reward);
    }

    public function test_an_ordinary_existing_order_is_untouched(): void
    {
        [, $customer] = $this->scenario();
        $order = $this->existingOrder($customer);

        $this->assertFalse((bool) $order->refresh()->is_reward);
    }

    public function test_a_refused_redemption_does_not_mark_the_order(): void
    {
        [$staff, $customer, $program, $wrap] = $this->scenario();
        // No reward granted — the customer has nothing to redeem.
        $order = $this->existingOrder($customer);

        Sanctum::actingAs($staff);

        $this->postJson("/api/orders/{$order->id}/rewards/redeem", [
            'reward_program_id' => $program->id,
            'item_id' => $wrap->id,
        ])->assertStatus(422);

        $this->assertFalse((bool) $order->refresh()->is_reward);
    }

    /**
     * @return array{0: User, 1: Customer, 2: RewardProgram, 3: Item}
     */
    private function scenario(): array
    {
        Status::query()->create(['name' => 'pending']);

        $staff = User::query()->create([
            'firstname' => 'Staff',
            'lastname' => 'Member',
            'username' => 'staff',
            'email' => 'staff@example.com',
            'password' => 'password',
            'role_id' => 1,
        ]);

        $customerUser = User::query()->create([
            'firstname' => 'Claude',
            'lastname' => 'Gumbs',
            'username' => 'claude',
            'email' => 'claude@example.com',
            'password' => 'password',
            'role_id' => 3,
        ]);

        $customer = Customer::query()->create([
            'name' => 'Claude Gumbs',
            'email' => 'claude@example.com',
            'source' => 'web-customer',
            'user_id' => $customerUser->id,
        ]);

        $wraps = Category::query()->create(['name' => 'Wraps', 'sort_order' => 1]);
        $wrap = Item::query()->create(['name' => 'Spinach Wrap', 'category_id' => $wraps->id, 'cost' => 9, 'active' => true]);

        $program = RewardProgram::query()->create([
            'name' => 'Buy 6 Wraps, Get 1 Free Wrap',
            'is_active' => true,
            'earn_category_id' => $wraps->id,
            'reward_category_id' => $wraps->id,
            'qualifying_item_quantity_required' => 6,
            'reward_quantity' => 1,
        ]);

        return [$staff, $customer, $program, $wrap];
    }

    private function grantReward(Customer $customer, RewardProgram $program): void
    {
        for ($i = 0; $i < 6; $i++) {
            RewardLedgerEntry::query()->create([
                'customer_id' => $customer->id,
                'reward_program_id' => $program->id,
                'type' => RewardLedgerEntry::TYPE_EARNED_PROGRESS,
                'progress_delta' => 1,
                'rewards_delta' => 0,
                'reason' => 'order_completed',
            ]);
        }

        app(RewardService::class)->rebuildAccount($customer->id, $program);
    }

    private function existingOrder(Customer $customer): Order
    {
        $pendingStatusId = Status::query()->where('name', 'pending')->value('id');

        return Order::query()->create([
            'number' => 'IAW-000001',
            'customer_id' => $customer->id,
            'status_id' => $pendingStatusId,
            'subtotal' => 12,
            'total' => 12,
            'is_delivery' => false,
            'source' => 'pos',
        ]);
    }
}
