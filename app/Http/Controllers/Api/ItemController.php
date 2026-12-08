<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Item;
use App\Models\ItemOption;
use App\Models\ItemOptionValue;
use App\Models\OptionDependency;
use App\Support\Ingredients\IngredientPresenter;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use OpenApi\Attributes as OA;

class ItemController extends Controller
{
    #[OA\Get(
        path: '/items',
        summary: 'List all items',
        description: 'Available to any Sanctum-authenticated role. Get all items with structured ingredients and optional filtering by category and active status.',
        tags: ['Items'],
        security: [['bearerAuth' => []]],
        parameters: [
            new OA\Parameter(name: 'category_id', in: 'query', required: false, description: 'Filter by category', schema: new OA\Schema(type: 'integer')),
            new OA\Parameter(name: 'active', in: 'query', required: false, description: 'Filter by active status', schema: new OA\Schema(type: 'boolean')),
        ],
        responses: [
            new OA\Response(
                response: 200,
                description: 'List of items',
                content: new OA\JsonContent(type: 'array', items: new OA\Items(ref: '#/components/schemas/ItemWithIngredients'))
            ),
            new OA\Response(response: 401, description: 'Unauthenticated'),
        ]
    )]
    public function index(Request $request, IngredientPresenter $ingredientPresenter): JsonResponse
    {
        $query = Item::query()
            ->withMedia(Item::IMAGE_TAG)
            ->with([
                'category' => fn ($query) => $query->withMedia(Category::IMAGE_TAG),
                'taxes',
                'ingredientRecords.allergens',
                'itemOptions.option',
                'itemOptions.itemOptionValues.optionValue',
                'itemOptions.itemOptionValues.optionDependency.childOption.option',
                'itemOptions.itemOptionValues.optionDependency.childOption.itemOptionValues.optionValue',
            ]);

        if ($request->has('category_id')) {
            $query->where('category_id', $request->category_id);
        }

        if ($request->has('active')) {
            $query->where('active', $request->boolean('active'));
        }

        $items = $query->get()
            ->each(function (Item $item): void {
                $item->includePrimaryImageMedia();
                $item->category?->includePrimaryImageMedia();
            });

        return response()->json($items->map($ingredientPresenter->item(...)));
    }

    #[OA\Post(
        path: '/items',
        summary: 'Create an item',
        description: 'Create a new menu item',
        tags: ['Items'],
        security: [['bearerAuth' => []]],
        requestBody: new OA\RequestBody(
            required: true,
            content: new OA\JsonContent(
                required: ['name'],
                properties: [
                    new OA\Property(property: 'name', type: 'string', example: 'Chicken Wrap'),
                    new OA\Property(property: 'description', type: 'string', nullable: true),
                    new OA\Property(property: 'cost', type: 'number', example: 9.99),
                    new OA\Property(property: 'category_id', type: 'integer', nullable: true),
                    new OA\Property(property: 'active', type: 'boolean', example: true),
                    new OA\Property(property: 'menu_visible', type: 'boolean', example: true, description: 'Whether the item is visible in customer menus'),
                    new OA\Property(property: 'media_id', type: 'integer', nullable: true, description: 'Media library asset to attach as the primary image'),
                    new OA\Property(property: 'image_path', type: 'string', nullable: true),
                    new OA\Property(property: 'short_code', type: 'string', nullable: true),
                    new OA\Property(property: 'tax_ids', type: 'array', items: new OA\Items(type: 'integer')),
                ]
            )
        ),
        responses: [
            new OA\Response(response: 201, description: 'Item created', content: new OA\JsonContent(ref: '#/components/schemas/Item')),
            new OA\Response(response: 401, description: 'Unauthenticated'),
            new OA\Response(response: 422, description: 'Validation error'),
        ]
    )]
    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'description' => 'nullable|string',
            'cost' => 'numeric|min:0',
            'category_id' => 'nullable|exists:categories,id',
            'active' => 'boolean',
            'menu_visible' => 'boolean',
            'media_id' => 'nullable|integer|exists:media,id',
            'image_path' => 'nullable|string',
            'short_code' => 'nullable|string|max:255',
        ]);

        $item = Item::create($validated);
        $this->syncPrimaryImage($item, $request);

        if ($request->has('tax_ids')) {
            $item->taxes()->sync($request->tax_ids);
        }

        $item->loadMedia(Item::IMAGE_TAG);
        $item->load(['category' => fn ($query) => $query->withMedia(Category::IMAGE_TAG), 'taxes']);
        $item->includePrimaryImageMedia();
        $item->category?->includePrimaryImageMedia();

        return response()->json($item, 201);
    }

    #[OA\Get(
        path: '/items/{id}',
        summary: 'Get an item',
        description: 'Available to any Sanctum-authenticated role. Get a single item with its relationships and structured ingredients.',
        tags: ['Items'],
        security: [['bearerAuth' => []]],
        parameters: [
            new OA\Parameter(name: 'id', in: 'path', required: true, description: 'Item ID', schema: new OA\Schema(type: 'integer')),
        ],
        responses: [
            new OA\Response(response: 200, description: 'Item details', content: new OA\JsonContent(ref: '#/components/schemas/ItemWithIngredients')),
            new OA\Response(response: 401, description: 'Unauthenticated'),
            new OA\Response(response: 404, description: 'Item not found'),
        ]
    )]
    public function show(Item $item, IngredientPresenter $ingredientPresenter): JsonResponse
    {
        $item
            ->loadMedia(Item::IMAGE_TAG)
            ->load([
                'category' => fn ($query) => $query->withMedia(Category::IMAGE_TAG),
                'taxes',
                'ingredientRecords.allergens',
                'itemOptions.option',
                'itemOptions.itemOptionValues.optionValue',
                'itemOptions.itemOptionValues.optionDependency.childOption.option',
                'itemOptions.itemOptionValues.optionDependency.childOption.itemOptionValues.optionValue',
            ]);
        $item->includePrimaryImageMedia();
        $item->category?->includePrimaryImageMedia();

        return response()->json($ingredientPresenter->item($item));
    }

    #[OA\Put(
        path: '/items/{id}',
        summary: 'Update an item',
        description: 'Update an existing item',
        tags: ['Items'],
        security: [['bearerAuth' => []]],
        parameters: [
            new OA\Parameter(name: 'id', in: 'path', required: true, description: 'Item ID', schema: new OA\Schema(type: 'integer')),
        ],
        requestBody: new OA\RequestBody(
            required: true,
            content: new OA\JsonContent(
                properties: [
                    new OA\Property(property: 'name', type: 'string'),
                    new OA\Property(property: 'description', type: 'string', nullable: true),
                    new OA\Property(property: 'cost', type: 'number'),
                    new OA\Property(property: 'category_id', type: 'integer', nullable: true),
                    new OA\Property(property: 'active', type: 'boolean'),
                    new OA\Property(property: 'menu_visible', type: 'boolean', description: 'Whether the item is visible in customer menus'),
                    new OA\Property(property: 'media_id', type: 'integer', nullable: true, description: 'Media library asset to attach as the primary image'),
                    new OA\Property(property: 'image_path', type: 'string', nullable: true),
                    new OA\Property(property: 'short_code', type: 'string', nullable: true),
                    new OA\Property(property: 'tax_ids', type: 'array', items: new OA\Items(type: 'integer')),
                ]
            )
        ),
        responses: [
            new OA\Response(response: 200, description: 'Item updated', content: new OA\JsonContent(ref: '#/components/schemas/Item')),
            new OA\Response(response: 401, description: 'Unauthenticated'),
            new OA\Response(response: 404, description: 'Item not found'),
            new OA\Response(response: 422, description: 'Validation error'),
        ]
    )]
    public function update(Request $request, Item $item): JsonResponse
    {
        $validated = $request->validate([
            'name' => 'string|max:255',
            'description' => 'nullable|string',
            'cost' => 'numeric|min:0',
            'category_id' => 'nullable|exists:categories,id',
            'active' => 'boolean',
            'menu_visible' => 'boolean',
            'media_id' => 'nullable|integer|exists:media,id',
            'image_path' => 'nullable|string',
            'short_code' => 'nullable|string|max:255',
        ]);

        $item->update($validated);
        $this->syncPrimaryImage($item, $request);

        if ($request->has('tax_ids')) {
            $item->taxes()->sync($request->tax_ids);
        }

        $item->loadMedia(Item::IMAGE_TAG);
        $item->load(['category' => fn ($query) => $query->withMedia(Category::IMAGE_TAG), 'taxes']);
        $item->includePrimaryImageMedia();
        $item->category?->includePrimaryImageMedia();

        return response()->json($item);
    }

    private function syncPrimaryImage(Item $item, Request $request): void
    {
        if (! $request->has('media_id')) {
            return;
        }

        if ($request->filled('media_id')) {
            $item->syncMedia((int) $request->input('media_id'), Item::IMAGE_TAG);

            return;
        }

        $item->detachMediaTags(Item::IMAGE_TAG);
    }

    #[OA\Delete(
        path: '/items/{id}',
        summary: 'Delete an item',
        description: 'Delete an item',
        tags: ['Items'],
        security: [['bearerAuth' => []]],
        parameters: [
            new OA\Parameter(name: 'id', in: 'path', required: true, description: 'Item ID', schema: new OA\Schema(type: 'integer')),
        ],
        responses: [
            new OA\Response(response: 204, description: 'Item deleted'),
            new OA\Response(response: 401, description: 'Unauthenticated'),
            new OA\Response(response: 404, description: 'Item not found'),
        ]
    )]
    public function destroy(Item $item): JsonResponse
    {
        $item->delete();

        return response()->json(null, 204);
    }

    #[OA\Post(
        path: '/items/{id}/options',
        summary: 'Sync item options',
        description: 'Replace all item options for an item in a single batch operation. Deletes existing options and creates new ones. Dependencies are scoped per parent ItemOptionValue; each dependency creates a dependent ItemOption linked to that parent value.',
        tags: ['Items'],
        security: [['bearerAuth' => []]],
        parameters: [
            new OA\Parameter(name: 'id', in: 'path', required: true, description: 'Item ID', schema: new OA\Schema(type: 'integer')),
        ],
        requestBody: new OA\RequestBody(
            required: true,
            content: new OA\JsonContent(
                required: ['options'],
                properties: [
                    new OA\Property(
                        property: 'options',
                        type: 'array',
                        items: new OA\Items(
                            properties: [
                                new OA\Property(property: 'option_id', type: 'integer', example: 1),
                                new OA\Property(property: 'sort_order', type: 'integer', nullable: true, example: 1),
                                new OA\Property(property: 'required', type: 'boolean', example: false),
                                new OA\Property(property: 'type', type: 'string', enum: ['single', 'multiple'], example: 'single'),
                                new OA\Property(property: 'range', type: 'integer', example: 0),
                                new OA\Property(property: 'max', type: 'integer', nullable: true, example: 2),
                                new OA\Property(property: 'min', type: 'integer', nullable: true, example: 0),
                                new OA\Property(property: 'qty', type: 'integer', nullable: true, example: 1),
                                new OA\Property(property: 'enable_qty', type: 'boolean', example: false),
                                new OA\Property(
                                    property: 'values',
                                    type: 'array',
                                    items: new OA\Items(
                                        properties: [
                                            new OA\Property(property: 'option_value_id', type: 'integer', example: 1),
                                            new OA\Property(property: 'price', type: 'number', example: 1.50),
                                            new OA\Property(property: 'in_stock', type: 'boolean', example: true),
                                            new OA\Property(property: 'qty', type: 'integer', nullable: true, example: 1),
                                            new OA\Property(property: 'option_dependency_id', type: 'integer', nullable: true),
                                            new OA\Property(
                                                property: 'dependency',
                                                type: 'object',
                                                nullable: true,
                                                description: 'Nested dependency for this parent value. API creates a dependent ItemOption per parent value and an OptionDependency link.',
                                                properties: [
                                                    new OA\Property(property: 'child_option_id', type: 'integer', description: 'The Option ID to use for the dependent ItemOption'),
                                                    new OA\Property(
                                                        property: 'child_values',
                                                        type: 'array',
                                                        items: new OA\Items(
                                                            properties: [
                                                                new OA\Property(property: 'option_value_id', type: 'integer'),
                                                                new OA\Property(property: 'price', type: 'number', description: 'Override price for the dependent ItemOptionValue'),
                                                            ]
                                                        )
                                                    ),
                                                ]
                                            ),
                                        ]
                                    )
                                ),
                            ]
                        )
                    ),
                ]
            )
        ),
        responses: [
            new OA\Response(
                response: 200,
                description: 'Item options synced',
                content: new OA\JsonContent(type: 'array', items: new OA\Items(ref: '#/components/schemas/ItemOption'))
            ),
            new OA\Response(response: 401, description: 'Unauthenticated'),
            new OA\Response(response: 404, description: 'Item not found'),
            new OA\Response(response: 422, description: 'Validation error'),
        ]
    )]
    public function syncOptions(Request $request, Item $item): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'options' => 'required|array',
            'options.*.option_id' => 'required|exists:options,id',
            'options.*.sort_order' => 'nullable|integer|min:0',
            'options.*.required' => 'boolean',
            'options.*.type' => 'nullable|string|in:dependent',
            'options.*.range' => 'integer|min:0',
            'options.*.max' => 'nullable|integer|min:0',
            'options.*.min' => 'nullable|integer|min:0',
            'options.*.qty' => 'nullable|integer|min:0',
            'options.*.enable_qty' => 'boolean',
            'options.*.values' => 'array',
            'options.*.values.*.option_value_id' => 'required|exists:option_values,id',
            'options.*.values.*.price' => 'nullable|numeric',
            'options.*.values.*.in_stock' => 'boolean',
            'options.*.values.*.qty' => 'nullable|integer|min:0',
            'options.*.values.*.option_dependency_id' => 'nullable|exists:option_dependencies,id',
            // Nested dependency object - API creates dependent ItemOption and OptionDependency
            'options.*.values.*.dependency' => 'nullable|array',
            'options.*.values.*.dependency.child_option_id' => 'required_with:options.*.values.*.dependency|exists:options,id',
            'options.*.values.*.dependency.child_values' => 'nullable|array',
            'options.*.values.*.dependency.child_values.*.option_value_id' => 'required|exists:option_values,id',
            'options.*.values.*.dependency.child_values.*.price' => 'nullable|numeric',
        ]);

        $validator->after(function ($validator) use ($request) {
            $options = $request->input('options', []);
            foreach ($options as $optionIndex => $optionData) {
                $enableQty = $optionData['enable_qty'] ?? false;
                if ($enableQty) {
                    continue;
                }

                foreach ($optionData['values'] ?? [] as $valueIndex => $valueData) {
                    if (array_key_exists('qty', $valueData) && $valueData['qty'] !== null) {
                        $validator->errors()->add(
                            "options.$optionIndex.values.$valueIndex.qty",
                            'Quantity is only allowed when the parent item option has enable_qty set to true.'
                        );
                    }
                }
            }
        });

        $validated = $validator->validate();

        $createdOptions = DB::transaction(function () use ($item, $validated) {
            // Delete existing option dependencies that reference this item's options
            $existingOptionIds = $item->itemOptions()->pluck('id')->toArray();
            if (! empty($existingOptionIds)) {
                OptionDependency::whereIn('child_option_id', $existingOptionIds)->delete();
            }

            // Delete existing item options (cascades to item_option_values via FK)
            ItemOption::where('item_id', $item->id)->delete();

            $createdOptions = [];

            foreach (array_values($validated['options']) as $index => $optionData) {
                $itemOption = ItemOption::create([
                    'item_id' => $item->id,
                    'option_id' => $optionData['option_id'],
                    'sort_order' => $optionData['sort_order'] ?? $index + 1,
                    'required' => $optionData['required'] ?? false,
                    'type' => $optionData['type'] ?? null,
                    'range' => $optionData['range'] ?? 0,
                    'max' => $optionData['max'] ?? null,
                    'min' => $optionData['min'] ?? null,
                    'qty' => $optionData['qty'] ?? null,
                    'enable_qty' => $optionData['enable_qty'] ?? false,
                ]);

                if (! empty($optionData['values'])) {
                    foreach ($optionData['values'] as $valueData) {
                        // Create the parent ItemOptionValue first
                        $itemOptionValue = ItemOptionValue::create([
                            'item_option_id' => $itemOption->id,
                            'option_value_id' => $valueData['option_value_id'],
                            'price' => $valueData['price'] ?? null,
                            'in_stock' => $valueData['in_stock'] ?? true,
                            'qty' => $itemOption->enable_qty ? ($valueData['qty'] ?? null) : null,
                            'option_dependency_id' => $valueData['option_dependency_id'] ?? null,
                        ]);

                        // If this value has a nested dependency, create the dependent ItemOption and OptionDependency
                        if (! empty($valueData['dependency'])) {
                            $dependencyData = $valueData['dependency'];

                            // Create the dependent ItemOption with type 'dependent'
                            $dependentItemOption = ItemOption::create([
                                'item_id' => $item->id,
                                'option_id' => $dependencyData['child_option_id'],
                                'sort_order' => (ItemOption::where('item_id', $item->id)->max('sort_order') ?? 0) + 1,
                                'required' => false,
                                'type' => 'dependent',
                                'range' => 0,
                                'max' => null,
                                'min' => null,
                                'qty' => null,
                                'enable_qty' => false,
                            ]);

                            // Create ItemOptionValues for the dependent option's values
                            if (! empty($dependencyData['child_values'])) {
                                foreach ($dependencyData['child_values'] as $childValueData) {
                                    ItemOptionValue::create([
                                        'item_option_id' => $dependentItemOption->id,
                                        'option_value_id' => $childValueData['option_value_id'],
                                        'price' => $childValueData['price'] ?? 0,
                                        'in_stock' => true,
                                        'option_dependency_id' => null,
                                    ]);
                                }
                            }

                            // Create the OptionDependency record linking parent value to child option
                            $optionDependency = OptionDependency::create([
                                'parent_option_value_id' => $itemOptionValue->id,
                                'child_option_id' => $dependentItemOption->id,
                            ]);

                            // Update the parent ItemOptionValue with the dependency ID
                            $itemOptionValue->update([
                                'option_dependency_id' => $optionDependency->id,
                            ]);

                            // Add the dependent option to created options list
                            $createdOptions[] = $dependentItemOption;
                        }
                    }
                }

                $createdOptions[] = $itemOption;
            }

            return $createdOptions;
        });

        // Load relationships including dependencies and return
        $itemOptions = ItemOption::with([
            'option',
            'itemOptionValues.optionValue',
            'itemOptionValues.optionDependency.childOption.option',
            'itemOptionValues.optionDependency.childOption.itemOptionValues.optionValue',
        ])
            ->whereIn('id', array_map(fn ($o) => $o->id, $createdOptions))
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get();

        return response()->json($itemOptions);
    }
}
