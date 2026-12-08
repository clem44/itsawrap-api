<?php

namespace Tests\Feature;

use App\Models\Allergen;
use App\Models\Ingredient;
use App\Models\Item;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class IngredientAllergenApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_catalog_reads_only_show_active_records(): void
    {
        $milk = Allergen::query()->create(['name' => 'milk', 'displayname' => 'Milk', 'active' => true]);
        $hiddenAllergen = Allergen::query()->create(['name' => 'hidden', 'displayname' => 'Hidden', 'active' => false]);
        $cheese = Ingredient::query()->create(['name' => 'cheese', 'displayname' => 'Cheese', 'active' => true]);
        $hiddenIngredient = Ingredient::query()->create(['name' => 'hidden', 'displayname' => 'Hidden', 'active' => false]);
        $cheese->allergens()->attach([$milk->id, $hiddenAllergen->id]);

        $this->getJson('/api/guest/ingredients')->assertOk()
            ->assertJsonCount(1)->assertJsonPath('0.id', $cheese->id)
            ->assertJsonPath('0.allergens.0.name', 'milk')
            ->assertJsonCount(1, '0.allergens');
        $this->getJson('/api/guest/ingredients/'.$cheese->id)->assertOk()
            ->assertJsonPath('displayname', 'Cheese');
        $this->getJson('/api/guest/ingredients/'.$hiddenIngredient->id)->assertNotFound();

        $this->getJson('/api/guest/allergens')->assertOk()
            ->assertJsonCount(1)->assertJsonPath('0.id', $milk->id);
        $this->getJson('/api/guest/allergens/'.$milk->id)->assertOk()
            ->assertJsonPath('displayname', 'Milk');
        $this->getJson('/api/guest/allergens/'.$hiddenAllergen->id)->assertNotFound();
    }

    public function test_authenticated_catalog_reads_include_inactive_records_for_any_role(): void
    {
        $allergen = Allergen::query()->create(['name' => 'milk', 'displayname' => 'Milk', 'active' => false]);
        $ingredient = Ingredient::query()->create(['name' => 'cheese', 'displayname' => 'Cheese', 'active' => false]);
        $ingredient->allergens()->attach($allergen);

        $this->getJson('/api/ingredients')->assertUnauthorized();
        $this->getJson('/api/allergens')->assertUnauthorized();

        Sanctum::actingAs($this->customer());

        $this->getJson('/api/ingredients')->assertOk()
            ->assertJsonPath('0.active', false)
            ->assertJsonPath('0.allergens.0.id', $allergen->id);
        $this->getJson('/api/ingredients/'.$ingredient->id)->assertOk()
            ->assertJsonPath('id', $ingredient->id);
        $this->getJson('/api/allergens')->assertOk()->assertJsonPath('0.id', $allergen->id);
        $this->getJson('/api/allergens/'.$allergen->id)->assertOk()
            ->assertJsonPath('active', false);
    }

    public function test_item_get_endpoints_embed_structured_ingredients_and_keep_legacy_text(): void
    {
        $milk = Allergen::query()->create(['name' => 'milk', 'displayname' => 'Milk', 'active' => true]);
        $cheese = Ingredient::query()->create(['name' => 'cheese', 'displayname' => 'Cheese', 'active' => true]);
        $cheese->allergens()->attach($milk);
        $item = Item::query()->create([
            'name' => 'Cheese Wrap', 'cost' => 9, 'active' => true, 'menu_visible' => true,
            'ingredients' => 'Cheese (legacy text)',
        ]);
        $item->ingredients()->attach($cheese);

        $this->getJson('/api/guest/menu')->assertOk()
            ->assertJsonPath('items.0.ingredients.0.name', 'cheese')
            ->assertJsonPath('items.0.ingredients.0.allergens.0.name', 'milk')
            ->assertJsonPath('items.0.ingredients_text', 'Cheese (legacy text)')
            ->assertJsonMissingPath('items.0.ingredient_records');

        Sanctum::actingAs($this->staff());

        $this->getJson('/api/items')->assertOk()
            ->assertJsonPath('0.ingredients.0.id', $cheese->id)
            ->assertJsonPath('0.ingredients_text', 'Cheese (legacy text)');
        $this->getJson('/api/items/'.$item->id)->assertOk()
            ->assertJsonPath('ingredients.0.displayname', 'Cheese')
            ->assertJsonPath('ingredients.0.allergens.0.id', $milk->id)
            ->assertJsonPath('ingredients_text', 'Cheese (legacy text)');
    }

    public function test_customer_can_read_items_with_ingredients_but_cannot_mutate_them(): void
    {
        $milk = Allergen::query()->create(['name' => 'milk', 'displayname' => 'Milk', 'active' => true]);
        $cheese = Ingredient::query()->create(['name' => 'cheese', 'displayname' => 'Cheese', 'active' => true]);
        $cheese->allergens()->attach($milk);
        $item = Item::query()->create(['name' => 'Cheese Wrap', 'cost' => 9, 'active' => true]);
        $item->ingredients()->attach($cheese);

        $this->getJson('/api/items')->assertUnauthorized();
        $this->getJson('/api/items/'.$item->id)->assertUnauthorized();

        Sanctum::actingAs($this->customer());

        $this->getJson('/api/items')->assertOk()
            ->assertJsonPath('0.ingredients.0.id', $cheese->id)
            ->assertJsonPath('0.ingredients.0.allergens.0.id', $milk->id);
        $this->getJson('/api/items/'.$item->id)->assertOk()
            ->assertJsonPath('ingredients.0.displayname', 'Cheese');

        $this->postJson('/api/items', ['name' => 'Customer Item'])->assertForbidden();
        $this->putJson('/api/items/'.$item->id, ['name' => 'Changed'])->assertForbidden();
    }

    private function customer(): User
    {
        return $this->user(3, 'ingredients-customer');
    }

    private function staff(): User
    {
        return $this->user(2, 'ingredients-staff');
    }

    private function user(int $roleId, string $username): User
    {
        return User::query()->create([
            'firstname' => 'Test', 'lastname' => 'User', 'username' => $username,
            'email' => $username.'@example.com', 'password' => 'password', 'role_id' => $roleId,
        ]);
    }
}
