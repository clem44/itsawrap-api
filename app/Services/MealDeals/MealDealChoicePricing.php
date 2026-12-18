<?php

namespace App\Services\MealDeals;

use App\Models\Item;
use App\Models\OptionValue;

class MealDealChoicePricing
{
    /**
     * @return array{price: float, regular_price: float, savings: float}
     */
    public function forOption(Item $item, array $group, OptionValue $choice): array
    {
        $item->loadMissing('itemOptions.itemOptionValues');

        $regularPrice = (float) ($item->itemOptions
            ->firstWhere('option_id', $group['option_id'] ?? null)
            ?->itemOptionValues->firstWhere('option_value_id', $choice->id)
            ?->price ?? $choice->price);

        $override = $group['prices'][(string) $choice->id] ?? null;
        $price = $override !== null
            ? (float) $override
            : (($group['paid_extra'] ?? false) ? (float) $choice->price : 0.0);

        return [
            'price' => $price,
            'regular_price' => $regularPrice,
            'savings' => $override !== null ? round(max(0, $regularPrice - $price), 2) : 0.0,
        ];
    }
}
