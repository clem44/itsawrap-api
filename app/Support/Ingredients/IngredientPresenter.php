<?php

namespace App\Support\Ingredients;

use App\Models\Allergen;
use App\Models\Ingredient;
use App\Models\Item;

class IngredientPresenter
{
    public function allergen(Allergen $allergen): array
    {
        return $allergen->only(['id', 'name', 'displayname', 'description', 'active']);
    }

    public function ingredient(Ingredient $ingredient): array
    {
        return [
            ...$ingredient->only(['id', 'name', 'displayname', 'description', 'active']),
            'allergens' => $ingredient->allergens->map($this->allergen(...))->all(),
        ];
    }

    public function item(Item $item): array
    {
        $data = $item->toArray();
        $data['ingredients_text'] = $item->getRawOriginal('ingredients');
        $data['ingredients'] = $item->ingredientRecords->map($this->ingredient(...))->all();
        unset($data['ingredient_records']);

        return $data;
    }
}
