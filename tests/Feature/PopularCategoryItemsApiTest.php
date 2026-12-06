<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Item;
use App\Models\Order;
use App\Models\Role;
use App\Models\Status;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class PopularCategoryItemsApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_items_are_ranked_by_units_sold_within_the_requested_category(): void
    {
        $sides = Category::query()->create(['name' => 'Sides']);
        $drinks = Category::query()->create(['name' => 'Drinks']);
        $fries = $this->item($sides, 'Fries');
        $slaw = $this->item($sides, 'Coleslaw');
        $soda = $this->item($drinks, 'Soda');
        $this->item($sides, 'Unsold Side');

        $this->sell($fries, 2, 'completed');
        $this->sell($fries, 3, 'delivered');
        $this->sell($slaw, 4, 'completed');
        $this->sell($soda, 20, 'completed');

        $this->getJson("/api/guest/categories/{$sides->id}/popular-items")
            ->assertOk()
            ->assertJsonCount(2)
            ->assertJsonPath('0.id', $fries->id)
            ->assertJsonPath('0.units_sold', 5)
            ->assertJsonPath('0.category.id', $sides->id)
            ->assertJsonPath('1.id', $slaw->id)
            ->assertJsonPath('1.units_sold', 4)
            ->assertJsonStructure([['id', 'name', 'units_sold', 'primary_image_url', 'item_options']]);

        $this->getJson("/api/guest/categories/{$sides->id}/popular-items?limit=1")
            ->assertOk()
            ->assertJsonCount(1)
            ->assertJsonPath('0.id', $fries->id);
    }

    public function test_pending_cancelled_deleted_and_reward_lines_do_not_count(): void
    {
        $sides = Category::query()->create(['name' => 'Sides']);
        $fries = $this->item($sides, 'Fries');
        $slaw = $this->item($sides, 'Coleslaw');

        $this->sell($fries, 2, 'completed');
        $this->sell($fries, 100, 'pending');
        $this->sell($fries, 100, 'cancelled');
        $this->sell($fries, 100, 'completed', reward: true);
        $deleted = $this->sell($fries, 100, 'completed');
        $deleted->delete();
        $this->sell($slaw, 3, 'completed');

        $this->getJson("/api/guest/categories/{$sides->id}/popular-items")
            ->assertOk()
            ->assertJsonPath('0.id', $slaw->id)
            ->assertJsonPath('0.units_sold', 3)
            ->assertJsonPath('1.id', $fries->id)
            ->assertJsonPath('1.units_sold', 2);
    }

    public function test_unavailable_categories_and_items_are_not_exposed(): void
    {
        $sides = Category::query()->create(['name' => 'Sides']);
        $visible = $this->item($sides, 'Fries');
        $hidden = $this->item($sides, 'Secret Side', ['menu_visible' => false]);
        $inactive = $this->item($sides, 'Retired Side', ['active' => false]);
        $this->sell($visible, 1, 'completed');
        $this->sell($hidden, 10, 'completed');
        $this->sell($inactive, 10, 'completed');

        $url = "/api/guest/categories/{$sides->id}/popular-items";
        $this->getJson($url)->assertOk()->assertJsonCount(1)->assertJsonPath('0.id', $visible->id);

        $sides->update(['menu_visibility' => false]);
        $this->getJson($url)->assertNotFound();
        $sides->update(['menu_visibility' => true, 'active' => false]);
        $this->getJson($url)->assertNotFound();
        $this->getJson('/api/guest/categories/999999/popular-items')->assertNotFound();
    }

    public function test_authenticated_mobile_roles_get_the_same_list_and_limit_is_validated(): void
    {
        $sides = Category::query()->create(['name' => 'Sides']);
        $fries = $this->item($sides, 'Fries');
        $this->sell($fries, 2, 'completed');
        $url = "/api/categories/{$sides->id}/popular-items";

        $this->getJson($url)->assertUnauthorized();
        $guestList = $this->getJson("/api/guest/categories/{$sides->id}/popular-items")->assertOk()->json();

        foreach ([Role::CUSTOMER_ID, Role::STAFF_ID, Role::DRIVER_ID] as $roleId) {
            Sanctum::actingAs($this->user($roleId));
            $this->getJson($url)->assertOk()->assertExactJson($guestList);
        }

        $this->getJson($url.'?limit=0')->assertUnprocessable()->assertJsonValidationErrors('limit');
        $this->getJson($url.'?limit=51')->assertUnprocessable()->assertJsonValidationErrors('limit');
        $this->getJson($url.'?limit=abc')->assertUnprocessable()->assertJsonValidationErrors('limit');
    }

    private function item(Category $category, string $name, array $attributes = []): Item
    {
        return Item::query()->create([
            'name' => $name,
            'category_id' => $category->id,
            'cost' => 5,
            'active' => true,
            'menu_visible' => true,
            ...$attributes,
        ]);
    }

    private function sell(Item $item, int $quantity, string $status, bool $reward = false): Order
    {
        $statusId = Status::query()->firstOrCreate(['name' => $status])->id;
        $order = Order::query()->create(['status_id' => $statusId]);
        $order->orderItems()->create([
            'item_id' => $item->id,
            'quantity' => $quantity,
            'price' => 5,
            'is_reward_item' => $reward,
        ]);

        return $order;
    }

    private function user(int $roleId): User
    {
        return User::query()->create([
            'firstname' => 'Mobile',
            'lastname' => 'User',
            'username' => 'mobile-'.$roleId,
            'email' => "mobile-{$roleId}@example.com",
            'password' => Hash::make('password'),
            'role_id' => $roleId,
        ]);
    }
}
