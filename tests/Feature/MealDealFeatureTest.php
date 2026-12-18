<?php

namespace Tests\Feature;

use App\Models\Branch;
use App\Models\CashSession;
use App\Models\Customer;
use App\Models\Item;
use App\Models\MealDeal;
use App\Models\Option;
use App\Models\Status;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class MealDealFeatureTest extends TestCase
{
    use RefreshDatabase;

    public function test_meal_deals_store_and_expose_allergens_and_additional_information(): void
    {
        $this->assertTrue(Schema::hasColumns('meal_deals', ['allergens', 'additional_info']));

        $this->seed();
        $deal = MealDeal::query()->where('name', 'The Albena')->firstOrFail();
        $deal->update([
            'allergens' => 'Contains wheat and milk.',
            'additional_info' => 'Available while supplies last.',
        ]);

        $this->getJson('/api/guest/meal-deals')
            ->assertOk()
            ->assertJsonPath('meal_deals.0.allergens', 'Contains wheat and milk.')
            ->assertJsonPath('meal_deals.0.additional_info', 'Available while supplies last.');
    }

    public function test_admin_can_manage_meal_deal_definition(): void
    {
        $this->seed();
        $admin = User::query()->create([
            'firstname' => 'Admin', 'lastname' => 'User', 'username' => 'meal-admin',
            'email' => 'meal-admin@example.com', 'password' => Hash::make('password'), 'role_id' => 1,
        ]);
        $deal = MealDeal::query()->where('name', 'The Albena')->firstOrFail();

        $this->actingAs($admin)->get(route('admin.meal-deals.index'))
            ->assertOk()
            ->assertSee('The Albena')
            ->assertSee('Create Meal Deal')
            ->assertSee('Edit Meal Deal')
            ->assertSee('Delete Meal Deal')
            ->assertSee('Set deal price or dependency')
            ->assertSee('Add dependency')
            ->assertSee('Deal price')
            ->assertSee('name="allergens"', false)
            ->assertSee('name="additional_info"', false)
            ->assertSee('name="service_charge_percent"', false)
            ->assertSee('Set to 0 to remove the service charge.');
        $this->actingAs($admin)->from(route('admin.meal-deals.index'))->post(route('admin.meal-deals.store'), [
            'form_action' => 'create',
            'name' => '',
        ])->assertRedirect(route('admin.meal-deals.index'))->assertSessionHasErrors(['name']);
        $this->actingAs($admin)->get(route('admin.meal-deals.index'))->assertOk()->assertSee('modalOpen: true', false);
        $this->actingAs($admin)->post(route('admin.meal-deals.store'), [
            'name' => 'Test Deal',
            'allergens' => 'Contains sesame.',
            'additional_info' => 'Best enjoyed fresh.',
            'base_price' => 12,
            'service_charge_rate' => 0.15,
            'primary_category_id' => $deal->primary_category_id,
            'primary_item_id' => $deal->primary_item_id,
            'selection_groups' => $deal->selection_groups,
            'is_active' => 1,
        ])->assertRedirect(route('admin.meal-deals.index'));
        $this->assertDatabaseHas('meal_deals', [
            'name' => 'Test Deal',
            'allergens' => 'Contains sesame.',
            'additional_info' => 'Best enjoyed fresh.',
        ]);
        $this->actingAs($admin)->put(route('admin.meal-deals.update', $deal), [
            'name' => 'The Albena',
            'allergens' => 'Contains wheat.',
            'additional_info' => 'Customization subject to availability.',
            'base_price' => 13,
            'service_charge_rate' => 0.15,
            'marketing_max_saving' => 4,
            'primary_category_id' => $deal->primary_category_id,
            'primary_item_id' => $deal->primary_item_id,
            'selection_groups' => $deal->selection_groups,
            'sort_order' => 2,
            'is_active' => 1,
        ])->assertRedirect(route('admin.meal-deals.index'));
        $deal->refresh();
        $this->assertSame(2, $deal->sort_order);
        $this->assertSame('Contains wheat.', $deal->allergens);
        $this->assertSame('Customization subject to availability.', $deal->additional_info);

        $this->actingAs($admin)->post(route('admin.meal-deals.store'), [
            'name' => 'Choose a Wrap Deal',
            'base_price' => '13.00',
            'service_charge_rate' => '0.15',
            'primary_category_id' => $deal->primary_category_id,
            'primary_item_id' => '',
            'selection_groups' => $deal->selection_groups,
        ])->assertRedirect(route('admin.meal-deals.index'))->assertSessionHasNoErrors();
        $this->assertDatabaseHas('meal_deals', ['name' => 'Choose a Wrap Deal', 'primary_category_id' => $deal->primary_category_id, 'primary_item_id' => null]);

        $side = Item::query()->where('name', 'V8 Original — 100% Vegetable Juice')->firstOrFail();
        $this->actingAs($admin)->post(route('admin.meal-deals.store'), [
            'name' => 'Menu Item Choice Deal', 'base_price' => 10, 'service_charge_rate' => 0.15,
            'primary_category_id' => $deal->primary_category_id, 'primary_item_id' => $deal->primary_item_id,
            'selection_groups' => [[
                'kind' => 'item', 'category_id' => $side->category_id,
                'allowed_ids' => [$side->id], 'min' => 1, 'max' => 1,
            ]],
        ])->assertRedirect(route('admin.meal-deals.index'))->assertSessionHasNoErrors();
        $itemGroup = MealDeal::query()->where('name', 'Menu Item Choice Deal')->firstOrFail()->selection_groups[0];
        $this->assertSame('item', $itemGroup['kind']);
        $this->assertSame('item_category_'.$side->category_id, $itemGroup['key']);

        $this->actingAs($admin)->delete(route('admin.meal-deals.destroy', $deal))->assertRedirect();
        $this->assertSoftDeleted($deal);
    }

    public function test_option_choice_can_have_a_meal_deal_price_and_expose_its_savings(): void
    {
        $this->seed();
        $deal = MealDeal::query()->where('name', 'The Albena')->firstOrFail();
        $groups = $deal->selection_groups;
        $chickenId = $groups[0]['allowed_ids'][0];
        $deal->primaryItem->itemOptions()
            ->where('option_id', $groups[0]['option_id'])
            ->firstOrFail()->itemOptionValues()
            ->where('option_value_id', $chickenId)
            ->firstOrFail()->update(['price' => 12]);

        $admin = User::query()->create([
            'firstname' => 'Admin', 'lastname' => 'User', 'username' => 'deal-price-admin',
            'email' => 'deal-price-admin@example.com', 'password' => Hash::make('password'), 'role_id' => 1,
        ]);
        $groups[0]['prices'] = [$chickenId => '11.00'];
        $invalidGroups = $groups;
        $invalidGroups[0]['prices'][$chickenId] = '-1.00';
        $this->actingAs($admin)->put(route('admin.meal-deals.update', $deal), [
            'name' => $deal->name,
            'base_price' => $deal->base_price,
            'service_charge_rate' => $deal->service_charge_rate,
            'primary_category_id' => $deal->primary_category_id,
            'primary_item_id' => $deal->primary_item_id,
            'selection_groups' => $invalidGroups,
        ])->assertSessionHasErrors(["selection_groups.0.prices.{$chickenId}"]);

        $this->actingAs($admin)->put(route('admin.meal-deals.update', $deal), [
            'name' => $deal->name,
            'base_price' => $deal->base_price,
            'service_charge_rate' => $deal->service_charge_rate,
            'primary_category_id' => $deal->primary_category_id,
            'primary_item_id' => $deal->primary_item_id,
            'selection_groups' => $groups,
            'is_active' => 1,
        ])->assertRedirect(route('admin.meal-deals.index'))->assertSessionHasNoErrors();

        $deal->refresh();
        $this->assertSame(11.0, (float) $deal->selection_groups[0]['prices'][(string) $chickenId]);
        $definition = $this->getJson('/api/guest/meal-deals')->assertOk()->json('meal_deals.0');
        $chicken = collect($definition['eligible_items'][0]['item_options'][0]['item_option_values'])
            ->firstWhere('choice_id', $chickenId);
        $this->assertSame(11.0, (float) $chicken['price']);
        $this->assertSame(12.0, (float) $chicken['regular_price']);
        $this->assertSame(1.0, (float) $chicken['savings']);

        $selection = [
            'meal_deal_id' => $deal->id,
            'quantity' => 2,
            'selections' => collect($deal->selection_groups)->mapWithKeys(fn (array $group) => [
                $group['key'] => array_slice($group['allowed_ids'], 0, $group['min']),
            ])->all(),
        ];
        $quote = $this->postJson('/api/guest/meal-deals/quote', ['meal_deals' => [$selection]])
            ->assertOk()
            ->assertJsonPath('meal_deals.0.extras_price', 11)
            ->assertJsonPath('meal_deals.0.option_savings', 1)
            ->assertJsonPath('option_savings', 2);
        $this->assertSame(12.0, (float) $quote->json('meal_deals.0.selections.'.$deal->selection_groups[0]['key'].'.0.regular_price'));

        Status::query()->firstOrCreate(['name' => 'pending']);
        $customer = Customer::query()->create(['name' => 'Guest', 'source' => 'guest-web']);
        $order = $this->postJson('/api/guest/orders', [
            'customer_id' => $customer->id, 'subtotal' => 0, 'service_charge' => 0,
            'total' => 0, 'is_delivery' => false, 'meal_deals' => [$selection],
        ])->assertCreated()->assertJsonPath('meal_deals.0.option_savings', 1);
        $this->assertDatabaseHas('order_item_options', [
            'order_item_id' => $order->json('order_items.0.id'),
            'option_value_id' => $chickenId,
            'price' => 11,
        ]);
    }

    public function test_admin_can_change_or_remove_a_meal_deal_service_charge(): void
    {
        $this->seed();
        $admin = User::query()->create([
            'firstname' => 'Admin', 'lastname' => 'User', 'username' => 'meal-charge-admin',
            'email' => 'meal-charge-admin@example.com', 'password' => Hash::make('password'), 'role_id' => 1,
        ]);
        $deal = MealDeal::query()->where('name', 'The Albena')->firstOrFail();
        $payload = [
            'name' => $deal->name,
            'base_price' => $deal->base_price,
            'primary_category_id' => $deal->primary_category_id,
            'primary_item_id' => $deal->primary_item_id,
            'selection_groups' => $deal->selection_groups,
            'is_active' => 1,
        ];

        $this->actingAs($admin)->put(route('admin.meal-deals.update', $deal), [
            ...$payload,
            'service_charge_percent' => 7.5,
        ])->assertRedirect(route('admin.meal-deals.index'))->assertSessionHasNoErrors();

        $this->getJson('/api/guest/meal-deals')
            ->assertOk()
            ->assertJsonPath('meal_deals.0.service_charge_rate', 0.075)
            ->assertJsonPath('meal_deals.0.service_charge', 0.98);

        $this->actingAs($admin)->put(route('admin.meal-deals.update', $deal), [
            ...$payload,
            'service_charge_percent' => 0,
        ])->assertRedirect(route('admin.meal-deals.index'))->assertSessionHasNoErrors();

        $this->getJson('/api/guest/meal-deals')
            ->assertOk()
            ->assertJsonPath('meal_deals.0.service_charge_rate', 0)
            ->assertJsonPath('meal_deals.0.service_charge', 0);
    }

    public function test_unavailable_active_deal_reports_why_it_is_missing_from_customer_list(): void
    {
        $this->seed();
        $deal = MealDeal::query()->where('name', 'The Albena')->firstOrFail();
        $originalPrimaryId = $deal->primary_item_id;
        $unconfigured = Item::query()->create([
            'name' => 'Unavailable Wrap', 'category_id' => $deal->primaryItem->category_id,
            'cost' => 0, 'active' => false,
        ]);
        $deal->update(['primary_item_id' => $unconfigured->id]);

        $admin = User::query()->create([
            'firstname' => 'Admin', 'lastname' => 'User', 'username' => 'meal-availability-admin',
            'email' => 'meal-availability-admin@example.com', 'password' => Hash::make('password'), 'role_id' => 1,
        ]);
        $this->actingAs($admin)->get(route('admin.meal-deals.index'))->assertOk()
            ->assertSee('Unavailable')
            ->assertSee('The selected item is unavailable.');

        $this->getJson('/api/guest/meal-deals')->assertOk()
            ->assertJsonCount(0, 'meal_deals')
            ->assertJsonPath('unavailable_meal_deals.0.name', 'The Albena')
            ->assertJsonPath('unavailable_meal_deals.0.issues.0', 'The selected item is unavailable.');

        $deal->update(['primary_item_id' => $originalPrimaryId]);
        $this->getJson('/api/guest/meal-deals')->assertOk()
            ->assertJsonPath('meal_deals.0.name', 'The Albena')
            ->assertJsonCount(0, 'unavailable_meal_deals');
    }

    private function albenaSelection(): array
    {
        $deal = MealDeal::query()->where('name', 'The Albena')->firstOrFail();
        $groups = collect($deal->selection_groups)->keyBy('key');

        return [
            'meal_deal_id' => $deal->id,
            'quantity' => 1,
            'selections' => [
                'protein' => [$groups['protein']['allowed_ids'][0]],
                'sauces' => array_slice($groups['sauces']['allowed_ids'], 0, 2),
                'free_additions' => [],
                'extras' => [],
                'side' => [$groups['side']['allowed_ids'][0]],
                'drink' => [$groups['drink']['allowed_ids'][0]],
            ],
        ];
    }

    public function test_category_deal_accepts_eligible_items_and_rejects_items_outside_its_category(): void
    {
        $this->seed();
        $deal = MealDeal::query()->where('name', 'The Albena')->firstOrFail();
        $solo = $deal->primaryItem;
        $anotherWrap = Item::query()->create([
            'name' => 'Another Wrap', 'category_id' => $deal->primary_category_id,
            'cost' => 9, 'active' => true, 'menu_visible' => true,
        ]);
        foreach ($solo->itemOptions()->with('itemOptionValues')->get() as $sourceOption) {
            $copy = $anotherWrap->itemOptions()->create([
                'option_id' => $sourceOption->option_id, 'type' => $sourceOption->type,
                'required' => $sourceOption->required, 'min' => $sourceOption->min, 'max' => $sourceOption->max,
            ]);
            foreach ($sourceOption->itemOptionValues as $value) {
                $copy->itemOptionValues()->create([
                    'option_value_id' => $value->option_value_id, 'price' => $value->price,
                    'in_stock' => $value->in_stock,
                ]);
            }
        }
        $deal->update(['primary_item_id' => null]);

        $this->getJson('/api/guest/meal-deals')->assertOk()
            ->assertJsonPath('meal_deals.0.primary_category_id', $deal->primary_category_id)
            ->assertJsonPath('meal_deals.0.eligible_items.0.id', $anotherWrap->id);

        $selection = $this->albenaSelection();
        $selection['item_id'] = $anotherWrap->id;
        $this->postJson('/api/guest/meal-deals/quote', ['meal_deals' => [$selection]])
            ->assertOk()->assertJsonPath('meal_deals.0.item_id', $anotherWrap->id)
            ->assertJsonPath('subtotal', 13);

        $selection['item_id'] = Item::query()->where('name', 'V8 Original — 100% Vegetable Juice')->firstOrFail()->id;
        $this->postJson('/api/guest/meal-deals/quote', ['meal_deals' => [$selection]])
            ->assertUnprocessable()->assertJsonValidationErrors(['meal_deals.0.item_id']);
    }

    public function test_customer_choices_can_mix_unattached_option_values_and_menu_items(): void
    {
        $this->seed();
        $deal = MealDeal::query()->where('name', 'The Albena')->firstOrFail();
        $flatbread = Option::query()->create(['name' => 'Flat bread']);
        $flatbreadValue = $flatbread->optionValues()->create(['name' => 'Spinach', 'price' => 2]);
        $side = Item::query()->where('name', 'Seasoned Fries')->firstOrFail();
        $groups = $deal->selection_groups;
        $groups[] = ['key' => 'option_'.$flatbread->id, 'label' => 'Flat bread', 'kind' => 'option',
            'option_id' => $flatbread->id, 'allowed_ids' => [$flatbreadValue->id],
            'min' => 1, 'max' => 1, 'paid_extra' => false];
        $groups[] = ['key' => 'item_category_'.$side->category_id, 'label' => 'Sides', 'kind' => 'item',
            'category_id' => $side->category_id, 'allowed_ids' => [$side->id],
            'min' => 1, 'max' => 1, 'paid_extra' => true];
        $deal->update(['selection_groups' => $groups]);

        $definition = $this->getJson('/api/guest/meal-deals')->assertOk()->json('meal_deals.0');
        $this->assertSame('Spinach', $definition['eligible_items'][0]['item_options'][6]['item_option_values'][0]['option_value']['name']);
        $this->assertSame('option', $definition['selection_groups'][6]['kind']);
        $this->assertSame('item', $definition['selection_groups'][7]['kind']);

        $selection = $this->albenaSelection();
        $selection['selections']['option_'.$flatbread->id] = [$flatbreadValue->id];
        $selection['selections']['item_category_'.$side->category_id] = [$side->id];
        $this->postJson('/api/guest/meal-deals/quote', ['meal_deals' => [$selection]])
            ->assertOk()
            ->assertJsonPath('meal_deals.0.selections.option_'.$flatbread->id.'.0.name', 'Spinach')
            ->assertJsonPath('meal_deals.0.selections.item_category_'.$side->category_id.'.0.name', 'Seasoned Fries')
            ->assertJsonPath('meal_deals.0.extras_price', (int) $side->cost);

        Status::query()->firstOrCreate(['name' => 'pending']);
        $customer = Customer::query()->create(['name' => 'Guest', 'source' => 'guest-web']);
        $order = $this->postJson('/api/guest/orders', [
            'customer_id' => $customer->id, 'subtotal' => 0, 'service_charge' => 0,
            'total' => 0, 'is_delivery' => false, 'meal_deals' => [$selection],
        ])->assertCreated()
            ->assertJsonPath('meal_deals.0.selections.item_category_'.$side->category_id.'.0.name', 'Seasoned Fries')
            ->assertJsonCount(1, 'order_items');
        $this->assertDatabaseHas('order_item_options', [
            'order_item_id' => $order->json('order_items.0.id'), 'option_value_id' => $flatbreadValue->id,
        ]);

        $selection['selections']['item_category_'.$side->category_id] = [$flatbreadValue->id];
        $this->postJson('/api/guest/meal-deals/quote', ['meal_deals' => [$selection]])
            ->assertUnprocessable()->assertJsonValidationErrors(['meal_deals.0.selections.item_category_'.$side->category_id]);
    }

    public function test_meal_deal_option_choices_can_trigger_dependent_options(): void
    {
        $this->seed();
        $deal = MealDeal::query()->where('name', 'The Albena')->firstOrFail();
        $protein = Option::query()->where('name', 'Protein')->firstOrFail();
        $steak = $protein->optionValues()->where('name', 'Steak')->firstOrFail();
        $temperature = Option::query()->create(['name' => 'Temperature', 'title' => 'Choose a temperature']);
        $mediumRare = $temperature->optionValues()->create(['name' => 'Medium rare', 'price' => 0]);
        $wellDone = $temperature->optionValues()->create(['name' => 'Well done', 'price' => 1.5]);
        $groups = $deal->selection_groups;
        $proteinIndex = collect($groups)->search(fn (array $group) => ($group['key'] ?? null) === 'protein');
        $groups[$proteinIndex]['dependencies'] = [[
            'parent_choice_id' => $steak->id,
            'option_id' => $temperature->id,
            'allowed_ids' => [$mediumRare->id, $wellDone->id],
            'prices' => [$mediumRare->id => 0, $wellDone->id => 1.5],
        ]];

        $admin = User::query()->create([
            'firstname' => 'Admin', 'lastname' => 'User', 'username' => 'meal-dependency-admin',
            'email' => 'meal-dependency-admin@example.com', 'password' => Hash::make('password'), 'role_id' => 1,
        ]);

        $this->actingAs($admin)->put(route('admin.meal-deals.update', $deal), [
            'name' => $deal->name,
            'base_price' => $deal->base_price,
            'service_charge_rate' => 0.15,
            'primary_category_id' => $deal->primary_category_id,
            'primary_item_id' => $deal->primary_item_id,
            'selection_groups' => $groups,
            'is_active' => 1,
        ])->assertRedirect(route('admin.meal-deals.index'))->assertSessionHasNoErrors();

        $deal->refresh();
        $savedGroups = $deal->selection_groups;
        $dependency = $savedGroups[$proteinIndex]['dependencies'][0];
        $dependencyKey = $dependency['key'];
        $this->assertSame("dependency_{$savedGroups[$proteinIndex]['key']}_{$steak->id}_{$temperature->id}", $dependencyKey);
        $this->assertSame($temperature->id, $dependency['option_id']);

        $definition = $this->getJson('/api/guest/meal-deals')->assertOk()->json('meal_deals.0');
        $proteinOption = collect($definition['eligible_items'][0]['item_options'])
            ->firstWhere('meal_deal_key', $savedGroups[$proteinIndex]['key']);
        $steakChoice = collect($proteinOption['item_option_values'])
            ->firstWhere('choice_id', $steak->id);
        $this->assertSame($dependencyKey, $steakChoice['option_dependency']['child_option']['meal_deal_key']);
        $this->assertSame('Choose a temperature', $steakChoice['option_dependency']['child_option']['option']['title']);
        $this->assertSame('Well done', $steakChoice['option_dependency']['child_option']['item_option_values'][1]['option_value']['name']);

        $selection = [
            'meal_deal_id' => $deal->id,
            'item_id' => $deal->primary_item_id,
            'quantity' => 1,
            'selections' => collect($savedGroups)->mapWithKeys(function (array $group): array {
                $ids = array_slice($group['allowed_ids'], 0, (int) $group['min']);
                while (($group['allow_duplicates'] ?? false) && count($ids) < (int) $group['min'] && $group['allowed_ids'] !== []) {
                    $ids[] = $group['allowed_ids'][0];
                }

                return [$group['key'] => $ids];
            })->all(),
        ];
        $selection['selections'][$savedGroups[$proteinIndex]['key']] = [$steak->id];
        $selection['selections'][$dependencyKey] = [$wellDone->id];
        $this->postJson('/api/guest/meal-deals/quote', ['meal_deals' => [$selection]])
            ->assertOk()
            ->assertJsonPath("meal_deals.0.selections.{$dependencyKey}.0.name", 'Well done')
            ->assertJsonPath('meal_deals.0.extras_price', 1.5);

        Status::query()->firstOrCreate(['name' => 'pending']);
        $customer = Customer::query()->create(['name' => 'Guest', 'source' => 'guest-web']);
        $order = $this->postJson('/api/guest/orders', [
            'customer_id' => $customer->id,
            'subtotal' => 0,
            'service_charge' => 0,
            'total' => 0,
            'is_delivery' => false,
            'meal_deals' => [$selection],
        ])->assertCreated();

        $this->assertDatabaseHas('order_item_options', [
            'order_item_id' => $order->json('order_items.0.id'),
            'option_value_id' => $wellDone->id,
            'parent_option_value_id' => $steak->id,
            'price' => 1.5,
        ]);
    }

    public function test_albena_is_quoted_and_ordered_with_persistent_identity(): void
    {
        $this->seed();
        Status::query()->firstOrCreate(['name' => 'pending']);
        $selection = $this->albenaSelection();

        $this->getJson('/api/guest/meal-deals')->assertOk()
            ->assertJsonPath('meal_deals.0.name', 'The Albena')
            ->assertJsonStructure(['meal_deals' => [['selection_groups' => [['choices']]]]]);

        $this->postJson('/api/guest/meal-deals/quote', ['meal_deals' => [$selection]])
            ->assertOk()
            ->assertJsonPath('subtotal', 13)
            ->assertJsonPath('service_charge', 1.95);

        $customer = Customer::query()->create(['name' => 'Guest', 'source' => 'guest-web']);
        $response = $this->postJson('/api/guest/orders', [
            'customer_id' => $customer->id,
            'subtotal' => 0,
            'service_charge' => 0,
            'total' => 0,
            'is_delivery' => false,
            'meal_deals' => [$selection],
        ]);

        $response->assertCreated()
            ->assertJsonPath('subtotal', '13.00')
            ->assertJsonPath('meal_deal_service_charge', '1.95')
            ->assertJsonPath('total', '14.95')
            ->assertJsonPath('meal_deals.0.name', 'The Albena')
            ->assertJsonPath('meal_deals.0.selections.primary_item.name', 'Solo Wrap')
            ->assertJsonCount(1, 'order_items');

        $purchaseId = $response->json('meal_deals.0.id');
        $this->assertDatabaseHas('order_items', ['order_meal_deal_id' => $purchaseId]);
        $this->assertDatabaseHas('order_item_options', ['order_item_id' => $response->json('order_items.0.id'), 'option_value_id' => $selection['selections']['drink'][0]]);

        $admin = User::query()->create([
            'firstname' => 'Admin', 'lastname' => 'User', 'username' => 'meal-order-admin',
            'email' => 'meal-order-admin@example.com', 'password' => Hash::make('password'), 'role_id' => 1,
        ]);
        $this->actingAs($admin)->get(route('admin.orders.show', $response->json('id')))
            ->assertOk()->assertSee('Meal Deal: The Albena')->assertSee('Deal base:')->assertSee('Drink:');
    }

    public function test_albena_rejects_invalid_choices_and_solo_wrap_as_a_regular_item(): void
    {
        $this->seed();
        $selection = $this->albenaSelection();
        $selection['selections']['side'] = [$selection['selections']['drink'][0]];

        $this->postJson('/api/guest/meal-deals/quote', ['meal_deals' => [$selection]])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['meal_deals.0.selections.side']);

        $selection['selections']['side'] = [['unexpected' => 'array']];
        $this->postJson('/api/guest/meal-deals/quote', ['meal_deals' => [$selection]])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['meal_deals.0.selections.side.0']);

        $soloId = MealDeal::query()->where('name', 'The Albena')->value('primary_item_id');
        $customer = Customer::query()->create(['name' => 'Guest', 'source' => 'guest-web']);
        $this->postJson('/api/guest/orders', [
            'customer_id' => $customer->id,
            'subtotal' => 0,
            'total' => 0,
            'is_delivery' => false,
            'items' => [['item_id' => $soloId, 'price' => 0, 'quantity' => 1]],
        ])->assertUnprocessable()->assertJsonValidationErrors(['items.0.item_id']);
    }

    public function test_big_boy_requires_two_different_proteins_even_when_the_option_value_ids_differ(): void
    {
        $this->seed();
        $protein = Option::query()->where('name', 'Protein')->firstOrFail();
        $protein2 = Option::query()->where('name', 'Protein 2')->firstOrFail();
        $wrapCategory = Item::query()->where('name', 'Solo Wrap')->firstOrFail()->category_id;
        $wrap = Item::query()->create(['name' => 'Big Boy Wrap', 'category_id' => $wrapCategory, 'cost' => 0, 'active' => true, 'menu_visible' => false]);
        foreach ([$protein, $protein2] as $option) {
            $itemOption = $wrap->itemOptions()->create(['option_id' => $option->id, 'type' => 'single']);
            foreach ($option->optionValues as $value) {
                $itemOption->itemOptionValues()->create(['option_value_id' => $value->id, 'price' => 0, 'in_stock' => true]);
            }
        }
        $first = $protein->optionValues()->where('name', 'Chicken')->firstOrFail();
        $same = $protein2->optionValues()->where('name', 'Chicken')->firstOrFail();
        $different = $protein2->optionValues()->where('name', 'Steak')->firstOrFail();
        $groups = [
            ['key' => 'protein', 'label' => 'Protein', 'kind' => 'option', 'option_id' => $protein->id, 'allowed_ids' => [$first->id], 'min' => 1, 'max' => 1],
            ['key' => 'protein_2', 'label' => 'Protein 2', 'kind' => 'option', 'option_id' => $protein2->id, 'allowed_ids' => [$same->id, $different->id], 'min' => 1, 'max' => 1],
        ];
        $deal = MealDeal::query()->create(['name' => 'Big Boy', 'base_price' => 25, 'primary_category_id' => $wrapCategory, 'primary_item_id' => $wrap->id, 'selection_groups' => $groups, 'is_active' => true]);

        $this->postJson('/api/guest/meal-deals/quote', ['meal_deals' => [[
            'meal_deal_id' => $deal->id, 'quantity' => 1,
            'selections' => ['protein' => [$first->id], 'protein_2' => [$same->id]],
        ]]])->assertUnprocessable()->assertJsonValidationErrors(['meal_deals.0.selections.protein_2']);

        $this->postJson('/api/guest/meal-deals/quote', ['meal_deals' => [[
            'meal_deal_id' => $deal->id, 'quantity' => 1,
            'selections' => ['protein' => [$first->id], 'protein_2' => [$different->id]],
        ]]])->assertOk()->assertJsonPath('subtotal', 25);
    }

    public function test_duplicate_sides_are_allowed_only_when_the_deal_group_permits_them(): void
    {
        $this->seed();
        $selection = $this->albenaSelection();
        $deal = MealDeal::query()->findOrFail($selection['meal_deal_id']);
        $side = $selection['selections']['side'][0];
        $selection['selections']['side'] = [$side, $side];
        $groups = $deal->selection_groups;
        foreach ($groups as &$group) {
            if ($group['key'] === 'side') {
                $group['min'] = 2;
                $group['max'] = 2;
            }
        }
        unset($group);
        $deal->update(['selection_groups' => $groups]);

        $this->postJson('/api/guest/meal-deals/quote', ['meal_deals' => [$selection]])
            ->assertUnprocessable()->assertJsonValidationErrors(['meal_deals.0.selections.side']);

        foreach ($groups as &$group) {
            if ($group['key'] === 'side') {
                $group['allow_duplicates'] = true;
            }
        }
        unset($group);
        $deal->update(['selection_groups' => $groups]);
        $this->postJson('/api/guest/meal-deals/quote', ['meal_deals' => [$selection]])
            ->assertOk()->assertJsonPath('subtotal', 13);
    }

    public function test_paid_extras_and_regular_items_are_priced_with_only_base_deal_service_charge(): void
    {
        $this->seed();
        Status::query()->firstOrCreate(['name' => 'pending']);
        $selection = $this->albenaSelection();
        $groups = collect(MealDeal::query()->findOrFail($selection['meal_deal_id'])->selection_groups)->keyBy('key');
        $selection['selections']['extras'] = [$groups['extras']['allowed_ids'][0]];
        $drink = Item::query()->where('name', 'V8 Original — 100% Vegetable Juice')->firstOrFail();
        $customer = Customer::query()->create(['name' => 'Guest', 'source' => 'guest-web']);
        $payload = [
            'customer_id' => $customer->id, 'subtotal' => 0, 'service_charge' => 0, 'total' => 0,
            'is_delivery' => false, 'meal_deals' => [$selection],
            'items' => [['item_id' => $drink->id, 'price' => 3, 'quantity' => 1]],
        ];

        $first = $this->postJson('/api/guest/orders', $payload, ['Idempotency-Key' => 'meal-mixed-1'])->assertCreated();
        $first->assertJsonPath('subtotal', '17.50')->assertJsonPath('meal_deal_service_charge', '1.95')->assertJsonPath('total', '19.45');
        $this->postJson('/api/guest/orders', $payload, ['Idempotency-Key' => 'meal-mixed-1'])->assertOk()->assertJsonPath('id', $first->json('id'));
        $this->assertDatabaseCount('order_meal_deals', 1);
    }

    public function test_authenticated_customer_can_order_meal_deal_without_regular_items(): void
    {
        $this->seed();
        Status::query()->firstOrCreate(['name' => 'pending']);
        $user = User::query()->create([
            'firstname' => 'Customer', 'lastname' => 'One', 'username' => 'meal-customer',
            'email' => 'meal-customer@example.com', 'password' => Hash::make('password'), 'role_id' => 3,
        ]);
        Sanctum::actingAs($user);
        $branchId = $this->openMainBranchSession();

        $this->postJson('/api/me/orders', [
            'branch_id' => $branchId,
            'subtotal' => 0, 'service_charge' => 0, 'total' => 0, 'is_delivery' => false,
            'items' => [], 'meal_deals' => [$this->albenaSelection()],
        ])->assertCreated()->assertJsonPath('meal_deals.0.name', 'The Albena');
    }

    /**
     * Customer orders are rejected unless their branch has an open cash
     * session — set one up and return the branch id to put on the payload.
     */
    private function openMainBranchSession(): int
    {
        $branch = Branch::query()->firstOrCreate(['name' => 'Main'], ['active' => true]);

        $cashier = User::query()->create([
            'firstname' => 'Meal', 'lastname' => 'Cashier', 'username' => 'meal-cashier',
            'email' => 'meal-cashier@example.com', 'password' => Hash::make('password'), 'role_id' => 1,
        ]);

        CashSession::query()->create([
            'user_id' => $cashier->id,
            'branch_id' => $branch->id,
            'opening_amount' => 0,
            'is_open' => true,
            'opened_at' => now(),
        ]);

        return $branch->id;
    }
}
