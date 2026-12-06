<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Item;
use App\Models\OptionValue;
use App\Support\Ingredients\IngredientPresenter;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use OpenApi\Attributes as OA;

class PopularCategoryItemsController extends Controller
{
    #[OA\Get(
        path: '/guest/categories/{category}/popular-items',
        summary: 'Get popular items in a category for the storefront',
        description: 'Returns active, menu-visible items with at least one sale, ranked by the total quantity on completed or delivered orders. Reward items, cancelled orders, and soft-deleted orders do not count.',
        tags: ['Guest'],
        parameters: [
            new OA\Parameter(name: 'category', in: 'path', required: true, schema: new OA\Schema(type: 'integer')),
            new OA\Parameter(name: 'limit', in: 'query', required: false, description: 'Number of items, from 1 to 50 (default 10)', schema: new OA\Schema(type: 'integer', default: 10, minimum: 1, maximum: 50)),
        ],
        responses: [
            new OA\Response(response: 200, description: 'Items ranked by units sold', content: new OA\JsonContent(type: 'array', items: new OA\Items(ref: '#/components/schemas/PopularItem'))),
            new OA\Response(response: 404, description: 'Category not found or not available on the menu'),
            new OA\Response(response: 422, description: 'Invalid limit'),
            new OA\Response(response: 429, description: 'Too many requests'),
        ]
    )]
    #[OA\Get(
        path: '/categories/{category}/popular-items',
        summary: 'Get popular items in a category',
        description: 'Sanctum-authenticated version of the storefront popularity list, available to all authenticated roles.',
        tags: ['Items'],
        security: [['bearerAuth' => []]],
        parameters: [
            new OA\Parameter(name: 'category', in: 'path', required: true, schema: new OA\Schema(type: 'integer')),
            new OA\Parameter(name: 'limit', in: 'query', required: false, description: 'Number of items, from 1 to 50 (default 10)', schema: new OA\Schema(type: 'integer', default: 10, minimum: 1, maximum: 50)),
        ],
        responses: [
            new OA\Response(response: 200, description: 'Items ranked by units sold', content: new OA\JsonContent(type: 'array', items: new OA\Items(ref: '#/components/schemas/PopularItem'))),
            new OA\Response(response: 401, description: 'Unauthenticated'),
            new OA\Response(response: 404, description: 'Category not found or not available on the menu'),
            new OA\Response(response: 422, description: 'Invalid limit'),
        ]
    )]
    public function __invoke(Request $request, Category $category, IngredientPresenter $ingredientPresenter): JsonResponse
    {
        abort_unless($category->active && $category->menu_visibility, 404);

        $validated = $request->validate([
            'limit' => ['sometimes', 'integer', 'min:1', 'max:50'],
        ]);
        $limit = (int) ($validated['limit'] ?? 10);

        $sales = DB::table('order_items')
            ->join('items as sold_items', 'sold_items.id', '=', 'order_items.item_id')
            ->join('orders', 'orders.id', '=', 'order_items.order_id')
            ->join('statuses', 'statuses.id', '=', 'orders.status_id')
            ->where('sold_items.category_id', $category->id)
            ->whereIn('statuses.name', ['completed', 'delivered'])
            ->whereNull('orders.deleted_at')
            ->where('order_items.is_reward_item', false)
            ->select('order_items.item_id')
            ->selectRaw('SUM(order_items.quantity) AS units_sold')
            ->groupBy('order_items.item_id');

        $items = Item::query()
            ->joinSub($sales, 'sales', fn ($join) => $join->on('items.id', '=', 'sales.item_id'))
            ->select('items.*')
            ->addSelect('sales.units_sold')
            ->where('items.category_id', $category->id)
            ->where('items.active', true)
            ->where('items.menu_visible', true)
            ->withMedia(Item::IMAGE_TAG)
            ->with([
                'category' => fn ($query) => $query->withMedia(Category::IMAGE_TAG),
                'taxes',
                'ingredientRecords.allergens',
                'itemOptions.option',
                'itemOptions.itemOptionValues.optionValue' => fn ($query) => $query->withMedia(OptionValue::IMAGE_TAG),
                'itemOptions.itemOptionValues.optionDependency.childOption.option',
                'itemOptions.itemOptionValues.optionDependency.childOption.itemOptionValues.optionValue' => fn ($query) => $query->withMedia(OptionValue::IMAGE_TAG),
            ])
            ->orderByDesc('sales.units_sold')
            ->orderBy('items.id')
            ->limit($limit)
            ->get()
            ->each(function (Item $item): void {
                $item->units_sold = (int) $item->units_sold;
                $item->includePrimaryImageMedia();
                $item->category?->includePrimaryImageMedia();

                foreach ($item->itemOptions as $itemOption) {
                    foreach ($itemOption->itemOptionValues as $value) {
                        $value->optionValue?->includePrimaryImageMedia();

                        foreach ($value->optionDependency?->childOption?->itemOptionValues ?? [] as $childValue) {
                            $childValue->optionValue?->includePrimaryImageMedia();
                        }
                    }
                }
            });

        return response()->json($items->map($ingredientPresenter->item(...)));
    }
}
