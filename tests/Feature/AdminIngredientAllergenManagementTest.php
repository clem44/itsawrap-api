<?php

namespace Tests\Feature;

use App\Models\Allergen;
use App\Models\Category;
use App\Models\Ingredient;
use App\Models\Item;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class AdminIngredientAllergenManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_tables_relationships_and_item_allergens(): void
    {
        $this->assertTrue(Schema::hasColumns('ingredients', ['name', 'displayname', 'description', 'active']));
        $this->assertTrue(Schema::hasColumns('allergens', ['name', 'displayname', 'description', 'active']));

        $milk = Allergen::query()->create(['name' => 'milk', 'displayname' => 'Milk', 'active' => true]);
        $wheat = Allergen::query()->create(['name' => 'wheat', 'displayname' => 'Wheat', 'active' => true]);
        $cheese = Ingredient::query()->create(['name' => 'cheese', 'displayname' => 'Cheese', 'active' => true]);
        $bread = Ingredient::query()->create(['name' => 'bread', 'displayname' => 'Bread', 'active' => true]);
        $cheese->allergens()->attach($milk);
        $bread->allergens()->attach([$milk->id, $wheat->id]);
        $item = Item::query()->create(['name' => 'Cheese sandwich', 'cost' => 5]);
        $item->ingredients()->attach([$cheese->id, $bread->id]);

        $this->assertSame(['bread', 'cheese'], $item->ingredients()->orderBy('name')->pluck('name')->all());
        $this->assertSame(['milk', 'wheat'], $item->relatedAllergens()->orderBy('name')->pluck('name')->all());
        $this->assertSame(2, $item->allergens()->count());
        $this->assertTrue($milk->ingredients()->whereKey($cheese->id)->exists());
        $this->assertTrue($item->fresh()->ingredientRecords->contains($cheese));
    }

    public function test_admin_can_manage_ingredients_and_allergens_and_assign_them_to_items(): void
    {
        $this->actingAs($this->admin());

        $this->post(route('admin.allergens.store'), [
            'name' => 'milk', 'displayname' => 'Milk', 'description' => 'Dairy', 'active' => '1',
        ])->assertRedirect(route('admin.allergens.index'));
        $milk = Allergen::query()->firstOrFail();

        $this->post(route('admin.ingredients.store'), [
            'name' => 'cheese', 'displayname' => 'Cheese', 'description' => 'Cheddar', 'active' => '1',
            'allergen_ids' => [$milk->id],
        ])->assertRedirect(route('admin.ingredients.index'));
        $cheese = Ingredient::query()->firstOrFail();
        $this->assertTrue($cheese->allergens()->whereKey($milk->id)->exists());
        $this->get(route('admin.ingredients.index'))
            ->assertOk()->assertSee('Cheese')->assertSee(route('admin.ingredients.update', $cheese), false);
        $this->get(route('admin.allergens.index'))
            ->assertOk()->assertSee('Milk')->assertSee(route('admin.allergens.update', $milk), false);

        $category = Category::query()->create(['name' => 'Food']);
        $this->post(route('admin.items.store'), [
            'name' => 'Cheese wrap', 'cost' => '5.00', 'category_id' => $category->id,
            'ingredient_ids' => [$cheese->id],
        ])->assertRedirect(route('admin.items.index'));
        $item = Item::query()->where('name', 'Cheese wrap')->firstOrFail();
        $this->assertTrue($item->ingredients()->whereKey($cheese->id)->exists());

        $this->delete(route('admin.ingredients.destroy', $cheese))
            ->assertSessionHas('error');
        $this->assertDatabaseHas('ingredients', ['id' => $cheese->id]);

        $this->put(route('admin.items.update', $item), [
            'name' => 'Cheese wrap', 'cost' => '5.00', 'category_id' => $category->id,
        ])->assertRedirect(route('admin.items.index'));
        $this->assertFalse($item->ingredients()->exists());

        $this->put(route('admin.ingredients.update', $cheese), [
            'name' => 'cheddar', 'displayname' => 'Cheddar', 'active' => '0',
        ])->assertRedirect(route('admin.ingredients.index'));
        $this->assertFalse($cheese->fresh()->active);
        $this->assertFalse($cheese->allergens()->exists());

        $this->put(route('admin.allergens.update', $milk), [
            'name' => 'dairy', 'displayname' => 'Dairy', 'active' => '0',
            'ingredient_ids' => [$cheese->id],
        ])->assertRedirect(route('admin.allergens.index'));
        $this->assertTrue($milk->fresh()->ingredients()->whereKey($cheese->id)->exists());

        $this->delete(route('admin.allergens.destroy', $milk))->assertSessionHas('error');
        $cheese->allergens()->detach();
        $this->delete(route('admin.allergens.destroy', $milk))->assertRedirect(route('admin.allergens.index'));
        $this->delete(route('admin.ingredients.destroy', $cheese))->assertRedirect(route('admin.ingredients.index'));
    }

    public function test_admin_pages_render_and_data_navigation_has_both_links(): void
    {
        $this->actingAs($this->admin());
        $this->get(route('admin.ingredients.index'))
            ->assertOk()->assertSee('Ingredient Management')->assertSee('New Ingredient')
            ->assertSee(route('admin.allergens.index'), false);
        $this->get(route('admin.allergens.index'))
            ->assertOk()->assertSee('Allergen Management')->assertSee('New Allergen')
            ->assertSee(route('admin.ingredients.index'), false);
    }

    private function admin(): User
    {
        return User::query()->create([
            'firstname' => 'Admin', 'lastname' => 'User', 'username' => 'catalog-admin',
            'email' => 'catalog-admin@example.com', 'password' => Hash::make('password'), 'role_id' => 1,
        ]);
    }
}
