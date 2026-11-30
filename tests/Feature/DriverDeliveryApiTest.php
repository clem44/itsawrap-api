<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\Delivery;
use App\Models\DeliveryWindow;
use App\Models\Order;
use App\Models\Role;
use App\Models\Status;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class DriverDeliveryApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_only_drivers_can_use_driver_routes(): void
    {
        $this->getJson('/api/driver/deliveries')->assertUnauthorized();

        Sanctum::actingAs($this->user(Role::STAFF_ID, 'staff'));
        $this->getJson('/api/driver/deliveries')->assertForbidden();
        $this->getJson('/api/driver/delivery-windows')->assertForbidden();
        $this->getJson('/api/statuses')->assertOk();

        Sanctum::actingAs($this->user(Role::DRIVER_ID, 'driver'));
        $this->getJson('/api/orders')->assertForbidden();
        $this->postJson('/api/payments', ['order_id' => 1, 'amount' => 1])->assertForbidden();
        $this->getJson('/api/statuses')->assertOk();
    }

    public function test_driver_sees_only_available_customer_delivery_orders_and_run_windows(): void
    {
        $driver = $this->user(Role::DRIVER_ID, 'driver');
        $other = $this->user(Role::DRIVER_ID, 'other');
        $window = $this->window();
        $guest = $this->delivery($window, 'guest-web');
        $customer = $this->delivery($window, 'web-customer');
        $this->delivery($window, 'pos');
        $this->delivery($window, 'guest-web', $other->id);
        $cancelled = $this->delivery($window, 'guest-web');
        $cancelled->order->update(['status_id' => Status::query()->create(['name' => 'cancelled'])->id]);

        Sanctum::actingAs($driver);
        $this->getJson('/api/driver/deliveries?date='.$this->date())
            ->assertOk()
            ->assertJsonCount(2, 'deliveries')
            ->assertJsonPath('deliveries.0.order.source', 'guest-web')
            ->assertJsonPath('deliveries.0.order.customer.name', 'Customer');
        $this->getJson('/api/driver/delivery-windows?date='.$this->date())
            ->assertOk()
            ->assertJsonPath('delivery_windows.0.delivery_window_id', $window->id)
            ->assertJsonPath('delivery_windows.0.available_count', 2)
            ->assertJsonPath('delivery_windows.0.my_count', 0);
        $this->getJson('/api/driver/deliveries/'.$guest->id)->assertOk();
        $this->getJson('/api/driver/deliveries/'.$customer->id)->assertOk();
        $this->getJson('/api/driver/deliveries/'.$cancelled->id)->assertNotFound();
    }

    public function test_driver_claims_a_dated_run_and_cannot_claim_another_drivers_delivery(): void
    {
        $driver = $this->user(Role::DRIVER_ID, 'driver');
        $other = $this->user(Role::DRIVER_ID, 'other');
        $window = $this->window();
        $first = $this->delivery($window, 'guest-web');
        $second = $this->delivery($window, 'web-customer');
        $otherDelivery = $this->delivery($window, 'guest-web', $other->id);

        Sanctum::actingAs($driver);
        $this->postJson('/api/driver/delivery-windows/'.$window->id.'/claim', ['delivery_date' => $this->date()])
            ->assertOk()->assertJsonPath('claimed_count', 2);
        $this->assertSame($driver->id, $first->fresh()->assigned_driver_id);
        $this->assertSame('assigned', $second->fresh()->status);
        $this->assertSame($other->id, $otherDelivery->fresh()->assigned_driver_id);
        $this->postJson('/api/driver/delivery-windows/'.$window->id.'/claim', ['delivery_date' => $this->date()])
            ->assertStatus(409);
        $this->getJson('/api/driver/deliveries?scope=mine&date='.$this->date())->assertJsonCount(2, 'deliveries');
        $this->getJson('/api/driver/deliveries/'.$otherDelivery->id)->assertNotFound();
        $this->patchJson('/api/driver/deliveries/'.$otherDelivery->id.'/status', ['status_id' => $otherDelivery->order->status_id])->assertNotFound();
        $this->postJson('/api/driver/deliveries/'.$otherDelivery->id.'/payments', ['amount' => 5, 'method' => 'cash'])->assertNotFound();
    }

    public function test_assigned_driver_can_update_order_status_and_add_payment_with_balance_validation(): void
    {
        $driver = $this->user(Role::DRIVER_ID, 'driver');
        $delivery = $this->delivery($this->window(), 'guest-web', $driver->id);
        $completed = Status::query()->create(['name' => 'completed']);

        Sanctum::actingAs($driver);
        $this->patchJson('/api/driver/deliveries/'.$delivery->id.'/status', ['status_id' => $completed->id])
            ->assertOk()->assertJsonPath('order.status.name', 'completed');
        $this->assertSame('delivered', $delivery->fresh()->status);
        $this->postJson('/api/driver/deliveries/'.$delivery->id.'/payments', ['amount' => '5.00', 'method' => 'cash'])
            ->assertCreated()->assertJsonPath('status', 'completed');
        $this->postJson('/api/driver/deliveries/'.$delivery->id.'/payments', ['amount' => '8.00', 'method' => 'card', 'card_last_four' => '1234'])
            ->assertCreated()->assertJsonPath('card_last_four', '1234');
        $this->postJson('/api/driver/deliveries/'.$delivery->id.'/payments', ['amount' => '1.00', 'method' => 'cash'])
            ->assertUnprocessable()->assertJsonValidationErrors('amount');
        $this->postJson('/api/driver/deliveries/'.$delivery->id.'/payments', ['amount' => '1.00', 'method' => 'card'])
            ->assertUnprocessable()->assertJsonValidationErrors('card_last_four');
        $this->assertDatabaseCount('payments', 2);
    }

    private function user(int $roleId, string $username): User
    {
        return User::query()->create([
            'firstname' => 'Test', 'lastname' => 'Driver', 'username' => $username,
            'email' => $username.'@example.com', 'password' => 'password', 'role_id' => $roleId,
        ]);
    }

    private function window(): DeliveryWindow
    {
        return DeliveryWindow::query()->create([
            'schedule_type' => DeliveryWindow::TYPE_WEEKLY,
            'start_time' => '10:00', 'end_time' => '11:00', 'capacity' => 10, 'is_active' => true,
        ]);
    }

    private function delivery(DeliveryWindow $window, string $source, ?int $driverId = null): Delivery
    {
        $customer = Customer::query()->create(['name' => 'Customer']);
        $status = Status::query()->firstOrCreate(['name' => 'pending']);
        $order = Order::query()->create([
            'customer_id' => $customer->id, 'status_id' => $status->id,
            'subtotal' => 13, 'total' => 13, 'is_delivery' => true, 'source' => $source,
        ]);

        return Delivery::query()->create([
            'order_id' => $order->id, 'delivery_window_id' => $window->id,
            'assigned_driver_id' => $driverId, 'delivery_date' => $this->date(),
            'window_start_at' => $this->date().' 10:00:00', 'window_end_at' => $this->date().' 11:00:00',
            'address' => 'Main Road', 'latitude' => 18.2, 'longitude' => -63.0,
            'status' => $driverId === null ? 'pending' : 'assigned',
        ]);
    }

    private function date(): string
    {
        return now(config('delivery.timezone', 'America/Anguilla'))->toDateString();
    }
}
