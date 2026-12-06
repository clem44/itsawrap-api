<?php

namespace App\Models;

use App\Models\Concerns\HasPrimaryImageMedia;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Plank\Mediable\Mediable;

class Item extends Model
{
    use HasFactory, HasPrimaryImageMedia, Mediable;

    protected $fillable = [
        'name',
        'description',
        'ingredients',
        'allergens',
        'cost',
        'category_id',
        'media_id',
        'stock_id',
        'active',
        'menu_visible',
        'image_path',
        'short_code',
    ];

    protected function casts(): array
    {
        return [
            'cost' => 'decimal:2',
            'active' => 'boolean',
            'menu_visible' => 'boolean',
        ];
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function itemOptions(): HasMany
    {
        return $this->hasMany(ItemOption::class)
            ->orderBy('sort_order')
            ->orderBy('id');
    }

    public function taxes(): BelongsToMany
    {
        return $this->belongsToMany(Tax::class, 'item_taxes');
    }

    public function branches(): BelongsToMany
    {
        return $this->belongsToMany(Branch::class, 'branch_items');
    }

    // The items table also has legacy free-text ingredients and allergens columns.
    // Use ingredientRecords for property access and ingredients() for relation queries.
    public function ingredientRecords(): BelongsToMany
    {
        return $this->belongsToMany(Ingredient::class, 'item_ingredient');
    }

    public function ingredients(): BelongsToMany
    {
        return $this->ingredientRecords();
    }

    public function relatedAllergens(): Builder
    {
        return Allergen::query()->whereHas('ingredients.items', fn (Builder $query) => $query->whereKey($this->getKey()));
    }

    // Method access returns the derived records; the allergens property remains legacy text.
    public function allergens(): Builder
    {
        return $this->relatedAllergens();
    }

    public function orderItems(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }
}
