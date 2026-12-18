<?php

namespace App\Http\Controllers\Api;

use OpenApi\Attributes as OA;

#[OA\Schema(
    schema: 'Category',
    properties: [
        new OA\Property(property: 'id', type: 'integer', example: 1),
        new OA\Property(property: 'name', type: 'string', example: 'Wraps'),
        new OA\Property(property: 'description', type: 'string', nullable: true, example: 'Delicious wraps'),
        new OA\Property(property: 'icon', type: 'string', nullable: true, example: 'wrap-icon'),
        new OA\Property(property: 'color', type: 'string', nullable: true, example: '#FF5733'),
        new OA\Property(property: 'sort_order', type: 'integer', example: 1),
        new OA\Property(property: 'menu_visibility', type: 'boolean', example: true),
        new OA\Property(property: 'primary_image_url', type: 'string', nullable: true, example: 'https://itsawrap.ai/storage/media-library/wraps.jpg'),
        new OA\Property(property: 'primary_media', ref: '#/components/schemas/PrimaryMedia', nullable: true),
        new OA\Property(property: 'created_at', type: 'string', format: 'date-time'),
        new OA\Property(property: 'updated_at', type: 'string', format: 'date-time'),
    ]
)]
#[OA\Schema(
    schema: 'Allergen',
    properties: [
        new OA\Property(property: 'id', type: 'integer', example: 1),
        new OA\Property(property: 'name', type: 'string', example: 'milk'),
        new OA\Property(property: 'displayname', type: 'string', example: 'Milk'),
        new OA\Property(property: 'description', type: 'string', nullable: true),
        new OA\Property(property: 'active', type: 'boolean', example: true),
    ]
)]
#[OA\Schema(
    schema: 'Ingredient',
    properties: [
        new OA\Property(property: 'id', type: 'integer', example: 1),
        new OA\Property(property: 'name', type: 'string', example: 'cheese'),
        new OA\Property(property: 'displayname', type: 'string', example: 'Cheese'),
        new OA\Property(property: 'description', type: 'string', nullable: true),
        new OA\Property(property: 'active', type: 'boolean', example: true),
        new OA\Property(property: 'allergens', type: 'array', items: new OA\Items(ref: '#/components/schemas/Allergen')),
    ]
)]
#[OA\Schema(
    schema: 'Item',
    properties: [
        new OA\Property(property: 'id', type: 'integer', example: 1),
        new OA\Property(property: 'name', type: 'string', example: 'Chicken Wrap'),
        new OA\Property(property: 'description', type: 'string', nullable: true),
        new OA\Property(property: 'cost', type: 'number', format: 'float', example: 9.99),
        new OA\Property(property: 'category_id', type: 'integer', nullable: true),
        new OA\Property(property: 'active', type: 'boolean', example: true),
        new OA\Property(property: 'menu_visible', type: 'boolean', example: true, description: 'Whether the item is visible in customer menus'),
        new OA\Property(property: 'image_path', type: 'string', nullable: true),
        new OA\Property(property: 'short_code', type: 'string', nullable: true),
        new OA\Property(property: 'primary_image_url', type: 'string', nullable: true, example: 'https://itsawrap.ai/storage/media-library/chicken-wrap.jpg'),
        new OA\Property(property: 'primary_media', ref: '#/components/schemas/PrimaryMedia', nullable: true),
        new OA\Property(property: 'created_at', type: 'string', format: 'date-time'),
        new OA\Property(property: 'updated_at', type: 'string', format: 'date-time'),
    ]
)]
#[OA\Schema(
    schema: 'ItemWithIngredients',
    allOf: [
        new OA\Schema(ref: '#/components/schemas/Item'),
        new OA\Schema(properties: [
            new OA\Property(property: 'ingredients', type: 'array', description: 'Assigned structured ingredients', items: new OA\Items(ref: '#/components/schemas/Ingredient')),
            new OA\Property(property: 'ingredients_text', type: 'string', nullable: true, description: 'Legacy free-text ingredients'),
        ]),
    ]
)]
#[OA\Schema(
    schema: 'PopularItem',
    allOf: [
        new OA\Schema(ref: '#/components/schemas/ItemWithIngredients'),
        new OA\Schema(properties: [
            new OA\Property(property: 'units_sold', type: 'integer', description: 'Total non-reward units on completed or delivered orders', example: 184),
        ]),
    ]
)]
#[OA\Schema(
    schema: 'PrimaryMedia',
    properties: [
        new OA\Property(property: 'id', type: 'integer', example: 10),
        new OA\Property(property: 'basename', type: 'string', example: 'chicken-wrap.jpg'),
        new OA\Property(property: 'filename', type: 'string', example: 'chicken-wrap'),
        new OA\Property(property: 'extension', type: 'string', example: 'jpg'),
        new OA\Property(property: 'mime_type', type: 'string', example: 'image/jpeg'),
        new OA\Property(property: 'aggregate_type', type: 'string', example: 'image'),
        new OA\Property(property: 'size', type: 'integer', nullable: true, example: 35248),
        new OA\Property(property: 'url', type: 'string', nullable: true, example: 'https://itsawrap.ai/storage/media-library/chicken-wrap.jpg'),
        new OA\Property(property: 'preview_url', type: 'string', nullable: true, example: 'https://itsawrap.ai/storage/media-library/chicken-wrap.jpg'),
        new OA\Property(property: 'alt', type: 'string', nullable: true, example: 'Chicken wrap on a plate'),
    ]
)]
#[OA\Schema(
    schema: 'Option',
    properties: [
        new OA\Property(property: 'id', type: 'integer', example: 1),
        new OA\Property(property: 'name', type: 'string', example: 'Size'),
        new OA\Property(property: 'title', type: 'string', nullable: true, example: 'Choose a size'),
        new OA\Property(property: 'description', type: 'string', nullable: true, example: 'Select the portion size for this item.'),
        new OA\Property(property: 'primary_image_url', type: 'string', nullable: true, example: 'https://itsawrap.ai/storage/media-library/protein.jpg'),
        new OA\Property(property: 'primary_media', ref: '#/components/schemas/PrimaryMedia', nullable: true),
        new OA\Property(property: 'created_at', type: 'string', format: 'date-time'),
        new OA\Property(property: 'updated_at', type: 'string', format: 'date-time'),
    ]
)]
#[OA\Schema(
    schema: 'OptionValue',
    properties: [
        new OA\Property(property: 'id', type: 'integer', example: 1),
        new OA\Property(property: 'option_id', type: 'integer', example: 1),
        new OA\Property(property: 'name', type: 'string', example: 'Large'),
        new OA\Property(property: 'price', type: 'number', format: 'float', example: 2.00),
        new OA\Property(property: 'primary_image_url', type: 'string', nullable: true, example: 'https://itsawrap.ai/storage/media-library/large.jpg'),
        new OA\Property(property: 'primary_media', ref: '#/components/schemas/PrimaryMedia', nullable: true),
        new OA\Property(property: 'created_at', type: 'string', format: 'date-time'),
        new OA\Property(property: 'updated_at', type: 'string', format: 'date-time'),
    ]
)]
#[OA\Schema(
    schema: 'ItemOption',
    properties: [
        new OA\Property(property: 'id', type: 'integer', example: 1),
        new OA\Property(property: 'item_id', type: 'integer', example: 1),
        new OA\Property(property: 'option_id', type: 'integer', example: 1),
        new OA\Property(property: 'sort_order', type: 'integer', example: 1),
        new OA\Property(property: 'required', type: 'boolean', example: false),
        new OA\Property(property: 'type', type: 'string', example: 'single'),
        new OA\Property(property: 'range', type: 'integer', example: 0),
        new OA\Property(property: 'max', type: 'integer', nullable: true, example: 2),
        new OA\Property(property: 'min', type: 'integer', nullable: true, example: 0),
        new OA\Property(property: 'qty', type: 'integer', nullable: true, example: 1),
        new OA\Property(property: 'enable_qty', type: 'boolean', example: false),
        new OA\Property(property: 'item', ref: '#/components/schemas/Item'),
        new OA\Property(property: 'option', ref: '#/components/schemas/Option'),
        new OA\Property(property: 'item_option_values', type: 'array', items: new OA\Items(ref: '#/components/schemas/ItemOptionValue')),
        new OA\Property(property: 'created_at', type: 'string', format: 'date-time'),
        new OA\Property(property: 'updated_at', type: 'string', format: 'date-time'),
    ]
)]
#[OA\Schema(
    schema: 'ItemOptionValue',
    properties: [
        new OA\Property(property: 'id', type: 'integer', example: 1),
        new OA\Property(property: 'item_option_id', type: 'integer', example: 1),
        new OA\Property(property: 'option_value_id', type: 'integer', example: 1),
        new OA\Property(property: 'price', type: 'number', format: 'float', example: 0.50),
        new OA\Property(property: 'in_stock', type: 'boolean', example: true),
        new OA\Property(property: 'qty', type: 'integer', nullable: true, example: 1),
        new OA\Property(property: 'option_dependency_id', type: 'integer', nullable: true, example: 2),
        new OA\Property(property: 'option_value', ref: '#/components/schemas/OptionValue'),
        new OA\Property(property: 'option_dependency', ref: '#/components/schemas/OptionDependency'),
        new OA\Property(property: 'created_at', type: 'string', format: 'date-time'),
        new OA\Property(property: 'updated_at', type: 'string', format: 'date-time'),
    ]
)]
#[OA\Schema(
    schema: 'OptionDependency',
    properties: [
        new OA\Property(property: 'id', type: 'integer', example: 1),
        new OA\Property(property: 'parent_option_value_id', type: 'integer', example: 10),
        new OA\Property(property: 'child_option_id', type: 'integer', example: 5),
        new OA\Property(property: 'parent_option_value', ref: '#/components/schemas/ItemOptionValue'),
        new OA\Property(property: 'child_option', ref: '#/components/schemas/ItemOption'),
        new OA\Property(property: 'created_at', type: 'string', format: 'date-time'),
        new OA\Property(property: 'updated_at', type: 'string', format: 'date-time'),
    ]
)]
#[OA\Schema(
    schema: 'Tax',
    properties: [
        new OA\Property(property: 'id', type: 'integer', example: 1),
        new OA\Property(property: 'name', type: 'string', example: 'Sales Tax'),
        new OA\Property(property: 'rate', type: 'number', format: 'float', example: 8.25),
        new OA\Property(property: 'active', type: 'boolean', example: true),
        new OA\Property(property: 'created_at', type: 'string', format: 'date-time'),
        new OA\Property(property: 'updated_at', type: 'string', format: 'date-time'),
    ]
)]
#[OA\Schema(
    schema: 'Customer',
    properties: [
        new OA\Property(property: 'id', type: 'integer', example: 1),
        new OA\Property(property: 'name', type: 'string', example: 'John Doe'),
        new OA\Property(property: 'firstname', type: 'string', nullable: true),
        new OA\Property(property: 'lastname', type: 'string', nullable: true),
        new OA\Property(property: 'phone', type: 'string', nullable: true, example: '555-1234'),
        new OA\Property(property: 'email', type: 'string', nullable: true, example: 'john@example.com'),
        new OA\Property(property: 'user_id', type: 'integer', nullable: true),
        new OA\Property(property: 'source', type: 'string', nullable: true),
        new OA\Property(property: 'gender', type: 'string', nullable: true),
        new OA\Property(property: 'address', type: 'string', nullable: true),
        new OA\Property(property: 'city', type: 'string', nullable: true),
        new OA\Property(property: 'state', type: 'string', nullable: true),
        new OA\Property(property: 'zip_code', type: 'string', nullable: true),
        new OA\Property(property: 'latitude', type: 'string', nullable: true, example: '18.2208000'),
        new OA\Property(property: 'longitude', type: 'string', nullable: true, example: '-63.0686000'),
        new OA\Property(property: 'country', type: 'string', nullable: true),
        new OA\Property(property: 'dob', type: 'string', format: 'date', nullable: true),
        new OA\Property(property: 'created_at', type: 'string', format: 'date-time'),
        new OA\Property(property: 'updated_at', type: 'string', format: 'date-time'),
    ]
)]
#[OA\Schema(
    schema: 'CustomerProfile',
    properties: [
        new OA\Property(property: 'firstname', type: 'string'),
        new OA\Property(property: 'lastname', type: 'string'),
        new OA\Property(property: 'phone', type: 'string', nullable: true),
        new OA\Property(property: 'gender', type: 'string', nullable: true),
        new OA\Property(property: 'address', type: 'string', nullable: true),
        new OA\Property(property: 'city', type: 'string', nullable: true),
        new OA\Property(property: 'state', type: 'string', nullable: true),
        new OA\Property(property: 'zip_code', type: 'string', nullable: true),
        new OA\Property(property: 'latitude', type: 'string', nullable: true),
        new OA\Property(property: 'longitude', type: 'string', nullable: true),
        new OA\Property(property: 'country', type: 'string', nullable: true),
        new OA\Property(property: 'dob', type: 'string', format: 'date', nullable: true),
    ]
)]
#[OA\Schema(
    schema: 'CashSession',
    properties: [
        new OA\Property(property: 'id', type: 'integer', example: 1),
        new OA\Property(property: 'user_id', type: 'integer', example: 1),
        new OA\Property(property: 'opening_amount', type: 'number', format: 'float', example: 100.00),
        new OA\Property(property: 'closing_amount', type: 'number', format: 'float', nullable: true),
        new OA\Property(property: 'expected_amount', type: 'number', format: 'float', nullable: true),
        new OA\Property(property: 'total_sales', type: 'number', format: 'float', example: 0),
        new OA\Property(property: 'total_tips', type: 'number', format: 'float', example: 0),
        new OA\Property(property: 'total_service_charge', type: 'number', format: 'float', example: 0),
        new OA\Property(property: 'total_withdrawals', type: 'number', format: 'float', example: 0),
        new OA\Property(property: 'is_open', type: 'boolean', example: true),
        new OA\Property(property: 'opened_at', type: 'string', format: 'date-time'),
        new OA\Property(property: 'closed_at', type: 'string', format: 'date-time', nullable: true),
        new OA\Property(property: 'created_at', type: 'string', format: 'date-time'),
        new OA\Property(property: 'updated_at', type: 'string', format: 'date-time'),
    ]
)]
#[OA\Schema(
    schema: 'Status',
    properties: [
        new OA\Property(property: 'id', type: 'integer', example: 1),
        new OA\Property(property: 'name', type: 'string', example: 'Pending'),
        new OA\Property(property: 'color', type: 'string', nullable: true, example: '#FFA500'),
        new OA\Property(property: 'sort_order', type: 'integer', example: 1),
        new OA\Property(property: 'created_at', type: 'string', format: 'date-time'),
        new OA\Property(property: 'updated_at', type: 'string', format: 'date-time'),
    ]
)]
#[OA\Schema(
    schema: 'MealDealSelectionGroup',
    properties: [
        new OA\Property(property: 'key', type: 'string', example: 'option_4'),
        new OA\Property(property: 'label', type: 'string', example: 'Protein'),
        new OA\Property(property: 'kind', type: 'string', enum: ['option', 'item'], example: 'option'),
        new OA\Property(property: 'option_id', type: 'integer', nullable: true, example: 4),
        new OA\Property(property: 'category_id', type: 'integer', nullable: true),
        new OA\Property(property: 'min', type: 'integer', example: 1),
        new OA\Property(property: 'max', type: 'integer', example: 1),
        new OA\Property(property: 'allow_duplicates', type: 'boolean', example: false),
        new OA\Property(property: 'paid_extra', type: 'boolean', example: false),
        new OA\Property(property: 'prices', type: 'object', description: 'Optional Meal Deal prices keyed by allowed option value ID. Omitted values use the group pricing rule.', additionalProperties: new OA\AdditionalProperties(type: 'number', format: 'float')),
        new OA\Property(property: 'allowed_ids', type: 'array', items: new OA\Items(type: 'integer')),
        new OA\Property(
            property: 'dependencies',
            description: 'Conditional child options keyed to a choice in this group.',
            type: 'array',
            items: new OA\Items(
                properties: [
                    new OA\Property(property: 'key', type: 'string', example: 'dependency_option_4_12_8'),
                    new OA\Property(property: 'parent_choice_id', type: 'integer', example: 12),
                    new OA\Property(property: 'option_id', type: 'integer', example: 8),
                    new OA\Property(property: 'allowed_ids', type: 'array', items: new OA\Items(type: 'integer')),
                    new OA\Property(property: 'prices', type: 'object', additionalProperties: new OA\AdditionalProperties(type: 'number', format: 'float')),
                ],
                type: 'object'
            )
        ),
        new OA\Property(
            property: 'choices',
            type: 'array',
            items: new OA\Items(properties: [
                new OA\Property(property: 'id', type: 'integer', example: 12),
                new OA\Property(property: 'name', type: 'string', example: 'Steak'),
            ], type: 'object')
        ),
    ]
)]
#[OA\Schema(
    schema: 'MealDealDependentOption',
    description: 'A conditional option shown after its parent Meal Deal choice is selected.',
    properties: [
        new OA\Property(property: 'id', type: 'string', example: 'meal-deal-dependent-option-dependency_option_4_12_8'),
        new OA\Property(property: 'meal_deal_key', type: 'string', description: 'Use this key in the selections object when submitting the dependent value.', example: 'dependency_option_4_12_8'),
        new OA\Property(property: 'option_id', type: 'integer', description: 'Underlying catalog Option ID.', example: 8),
        new OA\Property(property: 'option', type: 'object', properties: [
            new OA\Property(property: 'name', type: 'string', example: 'temperature'),
            new OA\Property(property: 'title', type: 'string', example: 'Temperature'),
        ]),
        new OA\Property(property: 'required', type: 'boolean', example: false),
        new OA\Property(property: 'min', type: 'integer', example: 0),
        new OA\Property(property: 'max', type: 'integer', example: 1),
        new OA\Property(property: 'type', type: 'string', enum: ['single'], example: 'single'),
        new OA\Property(
            property: 'item_option_values',
            type: 'array',
            items: new OA\Items(properties: [
                new OA\Property(property: 'id', type: 'string', example: 'meal-deal-dependent-choice-dependency_option_4_12_8-30'),
                new OA\Property(property: 'choice_id', type: 'integer', example: 30),
                new OA\Property(property: 'option_value', type: 'object', properties: [
                    new OA\Property(property: 'id', type: 'integer', example: 30),
                    new OA\Property(property: 'name', type: 'string', example: 'Medium rare'),
                    new OA\Property(property: 'primary_image_url', type: 'string', nullable: true),
                    new OA\Property(property: 'primary_media', ref: '#/components/schemas/PrimaryMedia', nullable: true),
                ]),
                new OA\Property(property: 'price', type: 'number', format: 'float', example: 1.50),
            ], type: 'object')
        ),
    ]
)]
#[OA\Schema(
    schema: 'MealDealItemOptionValue',
    properties: [
        new OA\Property(property: 'id', type: 'string', example: 'meal-deal-choice-option_4-12'),
        new OA\Property(property: 'choice_id', type: 'integer', example: 12),
        new OA\Property(property: 'option_value', type: 'object', properties: [
            new OA\Property(property: 'id', type: 'integer', example: 12),
            new OA\Property(property: 'name', type: 'string', example: 'Steak'),
            new OA\Property(property: 'primary_image_url', type: 'string', nullable: true),
            new OA\Property(property: 'primary_media', ref: '#/components/schemas/PrimaryMedia', nullable: true),
        ]),
        new OA\Property(property: 'price', type: 'number', format: 'float', example: 0),
        new OA\Property(property: 'regular_price', type: 'number', format: 'float', description: 'Regular price for this eligible item and choice.', example: 12.00),
        new OA\Property(property: 'savings', type: 'number', format: 'float', description: 'Difference from regular price when an explicit Meal Deal price is set.', example: 1.00),
        new OA\Property(
            property: 'option_dependency',
            description: 'Present when this choice triggers a dependent option; otherwise null.',
            type: 'object',
            nullable: true,
            properties: [
                new OA\Property(property: 'id', type: 'string', example: 'meal-deal-dependency-dependency_option_4_12_8'),
                new OA\Property(property: 'parent_option_value_id', type: 'integer', example: 12),
                new OA\Property(property: 'child_option_id', type: 'string', example: 'meal-deal-dependent-option-dependency_option_4_12_8'),
                new OA\Property(property: 'child_option', ref: '#/components/schemas/MealDealDependentOption'),
            ]
        ),
    ]
)]
#[OA\Schema(
    schema: 'MealDealItemOption',
    properties: [
        new OA\Property(property: 'id', type: 'string', example: 'meal-deal-group-option_4'),
        new OA\Property(property: 'meal_deal_key', type: 'string', example: 'option_4'),
        new OA\Property(property: 'meal_deal_kind', type: 'string', enum: ['option', 'item'], example: 'option'),
        new OA\Property(property: 'option_id', type: 'integer', nullable: true, example: 4),
        new OA\Property(property: 'option', type: 'object', properties: [
            new OA\Property(property: 'name', type: 'string', example: 'Protein'),
            new OA\Property(property: 'title', type: 'string', example: 'Protein'),
        ]),
        new OA\Property(property: 'required', type: 'boolean', example: true),
        new OA\Property(property: 'min', type: 'integer', example: 1),
        new OA\Property(property: 'max', type: 'integer', example: 1),
        new OA\Property(property: 'allow_duplicates', type: 'boolean', example: false),
        new OA\Property(property: 'type', type: 'string', enum: ['single', 'multiple'], example: 'single'),
        new OA\Property(property: 'item_option_values', type: 'array', items: new OA\Items(ref: '#/components/schemas/MealDealItemOptionValue')),
    ]
)]
#[OA\Schema(
    schema: 'MealDealEligibleItem',
    properties: [
        new OA\Property(property: 'id', type: 'integer', example: 5),
        new OA\Property(property: 'name', type: 'string', example: 'Build Your Wrap'),
        new OA\Property(property: 'description', type: 'string', nullable: true),
        new OA\Property(property: 'cost', type: 'number', format: 'float', example: 13.00),
        new OA\Property(property: 'category', type: 'object', properties: [
            new OA\Property(property: 'id', type: 'integer', example: 2),
            new OA\Property(property: 'name', type: 'string', example: 'Wraps'),
        ]),
        new OA\Property(property: 'item_options', type: 'array', items: new OA\Items(ref: '#/components/schemas/MealDealItemOption')),
    ]
)]
#[OA\Schema(
    schema: 'MealDealDefinition',
    properties: [
        new OA\Property(property: 'id', type: 'integer', example: 1),
        new OA\Property(property: 'name', type: 'string', example: 'The Albena'),
        new OA\Property(property: 'description', type: 'string', nullable: true),
        new OA\Property(property: 'allergens', type: 'string', nullable: true, example: 'Contains wheat and milk.'),
        new OA\Property(property: 'additional_info', type: 'string', nullable: true, example: 'Available while supplies last.'),
        new OA\Property(property: 'base_price', type: 'number', format: 'float', example: 13.00),
        new OA\Property(property: 'service_charge_rate', type: 'number', format: 'float', example: 0.15),
        new OA\Property(property: 'service_charge', type: 'number', format: 'float', example: 1.95),
        new OA\Property(property: 'marketing_max_saving', type: 'number', format: 'float', nullable: true),
        new OA\Property(property: 'image_url', type: 'string', nullable: true),
        new OA\Property(property: 'primary_category_id', type: 'integer', nullable: true),
        new OA\Property(property: 'primary_category_name', type: 'string', nullable: true),
        new OA\Property(property: 'primary_item_id', type: 'integer', nullable: true),
        new OA\Property(property: 'selection_groups', type: 'array', items: new OA\Items(ref: '#/components/schemas/MealDealSelectionGroup')),
        new OA\Property(property: 'eligible_items', type: 'array', items: new OA\Items(ref: '#/components/schemas/MealDealEligibleItem')),
    ]
)]
#[OA\Schema(
    schema: 'MealDealOrderSelection',
    required: ['meal_deal_id', 'quantity', 'selections'],
    properties: [
        new OA\Property(property: 'meal_deal_id', type: 'integer', example: 1),
        new OA\Property(property: 'item_id', type: 'integer', nullable: true, example: 5),
        new OA\Property(property: 'quantity', type: 'integer', example: 1),
        new OA\Property(property: 'participant_client_id', type: 'string', nullable: true, example: 'person-0'),
        new OA\Property(property: 'selections', type: 'object', description: 'Meal Deal group keys and dependent child_option.meal_deal_key values map to arrays of chosen item or option value IDs.', additionalProperties: new OA\AdditionalProperties(type: 'array', items: new OA\Items(type: 'integer'))),
    ]
)]
#[OA\Schema(
    schema: 'PurchasedMealDeal',
    properties: [
        new OA\Property(property: 'id', type: 'integer'),
        new OA\Property(property: 'meal_deal_id', type: 'integer'),
        new OA\Property(property: 'name', type: 'string'),
        new OA\Property(property: 'quantity', type: 'integer'),
        new OA\Property(property: 'base_price', type: 'string'),
        new OA\Property(property: 'extras_price', type: 'string'),
        new OA\Property(property: 'option_savings', type: 'number', format: 'float', description: 'Per-unit savings from explicitly discounted option choices.'),
        new OA\Property(property: 'service_charge', type: 'string'),
        new OA\Property(property: 'selections', type: 'object', description: 'Purchase-time snapshot of selected names and prices.'),
    ]
)]
#[OA\Schema(
    schema: 'Order',
    properties: [
        new OA\Property(property: 'id', type: 'integer', example: 1),
        new OA\Property(property: 'user_id', type: 'integer', example: 1),
        new OA\Property(property: 'customer_id', type: 'integer', nullable: true),
        new OA\Property(property: 'cash_session_id', type: 'integer', nullable: true),
        new OA\Property(property: 'status_id', type: 'integer', example: 1),
        new OA\Property(property: 'order_number', type: 'string', example: 'ORD-001'),
        new OA\Property(property: 'subtotal', type: 'number', format: 'float', example: 25.99),
        new OA\Property(property: 'tax_amount', type: 'number', format: 'float', example: 2.14),
        new OA\Property(property: 'discount_amount', type: 'number', format: 'float', example: 0),
        new OA\Property(property: 'total', type: 'number', format: 'float', example: 28.13),
        new OA\Property(property: 'meal_deal_service_charge', type: 'number', format: 'float', example: 1.95),
        new OA\Property(property: 'delivery_fee', type: 'number', format: 'float', example: 0),
        new OA\Property(property: 'meal_deals', type: 'array', items: new OA\Items(ref: '#/components/schemas/PurchasedMealDeal')),
        new OA\Property(property: 'notes', type: 'string', nullable: true),
        new OA\Property(property: 'created_at', type: 'string', format: 'date-time'),
        new OA\Property(property: 'updated_at', type: 'string', format: 'date-time'),
    ]
)]
#[OA\Schema(
    schema: 'OrderParticipant',
    properties: [
        new OA\Property(property: 'id', type: 'integer', example: 1),
        new OA\Property(property: 'order_id', type: 'integer', example: 1),
        new OA\Property(property: 'client_id', type: 'string', nullable: true, example: 'person-0'),
        new OA\Property(property: 'name', type: 'string', example: 'Alex Carter'),
        new OA\Property(property: 'is_primary', type: 'boolean', example: true),
        new OA\Property(property: 'sort_order', type: 'integer', example: 0),
        new OA\Property(property: 'subtotal', type: 'number', format: 'float', nullable: true, example: 12.50),
        new OA\Property(property: 'created_at', type: 'string', format: 'date-time'),
        new OA\Property(property: 'updated_at', type: 'string', format: 'date-time'),
    ]
)]
#[OA\Schema(
    schema: 'GuestOrderParticipant',
    properties: [
        new OA\Property(property: 'client_id', type: 'string', example: 'person-0'),
        new OA\Property(property: 'name', type: 'string', example: 'Alex Carter'),
        new OA\Property(property: 'is_primary', type: 'boolean', example: true),
        new OA\Property(property: 'subtotal', type: 'number', format: 'float', example: 12.50),
    ]
)]
#[OA\Schema(
    schema: 'OrderItem',
    properties: [
        new OA\Property(property: 'id', type: 'integer', example: 1),
        new OA\Property(property: 'order_id', type: 'integer', example: 1),
        new OA\Property(property: 'order_participant_id', type: 'integer', nullable: true, example: 1),
        new OA\Property(property: 'participant', ref: '#/components/schemas/OrderParticipant', nullable: true),
        new OA\Property(property: 'item_id', type: 'integer', example: 1),
        new OA\Property(property: 'order_meal_deal_id', type: 'integer', nullable: true),
        new OA\Property(property: 'quantity', type: 'integer', example: 2),
        new OA\Property(property: 'is_reward_item', type: 'boolean', example: false),
        new OA\Property(property: 'reward_program_id', type: 'integer', nullable: true, example: 1),
        new OA\Property(property: 'reward_ledger_entry_id', type: 'integer', nullable: true, example: 10),
        new OA\Property(property: 'reward_discount_amount', type: 'number', format: 'float', nullable: true, example: 12.50),
        new OA\Property(property: 'referral_program_id', type: 'integer', nullable: true, example: 1),
        new OA\Property(property: 'referral_ledger_entry_id', type: 'integer', nullable: true, example: 10),
        new OA\Property(property: 'unit_price', type: 'number', format: 'float', example: 9.99),
        new OA\Property(property: 'total_price', type: 'number', format: 'float', example: 19.98),
        new OA\Property(property: 'notes', type: 'string', nullable: true),
        new OA\Property(property: 'created_at', type: 'string', format: 'date-time'),
        new OA\Property(property: 'updated_at', type: 'string', format: 'date-time'),
    ]
)]
#[OA\Schema(
    schema: 'GuestOrderLookup',
    properties: [
        new OA\Property(property: 'token', type: 'string', example: 'z0Zpgxd5WHC0x0QxLzSfHmW8n5k4xJ0l6DOLxP9pWcMKRz4OzVzMxE2oOfqg1PtA'),
        new OA\Property(property: 'expires_at', type: 'string', format: 'date-time', nullable: true),
        new OA\Property(property: 'status_url', type: 'string', example: 'https://itsawrap.ai/api/guest/orders/IAW-000123?token=z0Zpgxd5WHC0x0QxLzSfHmW8n5k4xJ0l6DOLxP9pWcMKRz4OzVzMxE2oOfqg1PtA'),
    ]
)]
#[OA\Schema(
    schema: 'GuestOrderDetails',
    properties: [
        new OA\Property(property: 'number', type: 'string', example: 'IAW-000123'),
        new OA\Property(property: 'status', type: 'object', nullable: true, properties: [
            new OA\Property(property: 'id', type: 'integer', example: 1),
            new OA\Property(property: 'name', type: 'string', example: 'pending'),
        ]),
        new OA\Property(property: 'subtotal', type: 'string', example: '13.50'),
        new OA\Property(property: 'discount', type: 'string', nullable: true, example: '0.00'),
        new OA\Property(property: 'discount_percent', type: 'string', nullable: true, example: '0.00'),
        new OA\Property(property: 'service_charge', type: 'string', example: '0.00'),
        new OA\Property(property: 'meal_deal_service_charge', type: 'string', example: '1.95'),
        new OA\Property(property: 'delivery_fee', type: 'string', example: '0.00'),
        new OA\Property(property: 'meal_deals', type: 'array', items: new OA\Items(ref: '#/components/schemas/PurchasedMealDeal')),
        new OA\Property(property: 'total', type: 'string', example: '13.50'),
        new OA\Property(property: 'comments', type: 'string', nullable: true),
        new OA\Property(property: 'placed_at', type: 'string', format: 'date-time', nullable: true),
        new OA\Property(property: 'is_delivery', type: 'boolean', example: false),
        new OA\Property(
            property: 'participants',
            type: 'array',
            items: new OA\Items(ref: '#/components/schemas/GuestOrderParticipant')
        ),
        new OA\Property(property: 'delivery', type: 'object', nullable: true, properties: [
            new OA\Property(property: 'delivery_date', type: 'string', format: 'date', example: '2026-08-31'),
            new OA\Property(property: 'window_start_at', type: 'string', format: 'date-time'),
            new OA\Property(property: 'window_end_at', type: 'string', format: 'date-time'),
            new OA\Property(property: 'address', type: 'string', example: '123 Main Road, The Valley'),
            new OA\Property(property: 'latitude', type: 'string', example: '18.2208000'),
            new OA\Property(property: 'longitude', type: 'string', example: '-63.0686000'),
            new OA\Property(property: 'delivery_instructions', type: 'string', nullable: true, example: 'Call on arrival'),
            new OA\Property(property: 'status', type: 'string', example: 'pending'),
        ]),
        new OA\Property(
            property: 'order_items',
            type: 'array',
            items: new OA\Items(
                properties: [
                    new OA\Property(property: 'item', type: 'object', nullable: true, properties: [
                        new OA\Property(property: 'name', type: 'string', example: 'Chicken Wrap'),
                    ]),
                    new OA\Property(property: 'participant', type: 'object', nullable: true, properties: [
                        new OA\Property(property: 'name', type: 'string', example: 'Alex Carter'),
                        new OA\Property(property: 'is_primary', type: 'boolean', example: true),
                    ]),
                    new OA\Property(property: 'price', type: 'string', example: '12.50'),
                    new OA\Property(property: 'order_meal_deal_id', type: 'integer', nullable: true),
                    new OA\Property(property: 'quantity', type: 'integer', example: 1),
                    new OA\Property(property: 'comment', type: 'string', nullable: true),
                    new OA\Property(
                        property: 'options',
                        type: 'array',
                        items: new OA\Items(
                            properties: [
                                new OA\Property(property: 'name', type: 'string', nullable: true, example: 'BBQ'),
                                new OA\Property(property: 'option_name', type: 'string', nullable: true, example: 'Sauce'),
                                new OA\Property(property: 'price', type: 'string', example: '1.00'),
                                new OA\Property(property: 'qty', type: 'integer', nullable: true, example: 1),
                            ]
                        )
                    ),
                ]
            )
        ),
        new OA\Property(property: 'created_at', type: 'string', format: 'date-time', nullable: true),
        new OA\Property(property: 'updated_at', type: 'string', format: 'date-time', nullable: true),
    ]
)]
#[OA\Schema(
    schema: 'GuestOrderResponse',
    allOf: [
        new OA\Schema(ref: '#/components/schemas/GuestOrderDetails'),
        new OA\Schema(properties: [
            new OA\Property(property: 'id', type: 'integer', example: 123),
            new OA\Property(property: 'customer_id', type: 'integer', nullable: true, example: 1),
            new OA\Property(property: 'status_id', type: 'integer', example: 1),
            new OA\Property(property: 'is_reward', type: 'boolean', example: false),
            new OA\Property(property: 'session_id', type: 'integer', nullable: true),
            new OA\Property(property: 'source', type: 'string', example: 'guest-web'),
            new OA\Property(property: 'lookup', ref: '#/components/schemas/GuestOrderLookup'),
        ]),
    ]
)]
#[OA\Schema(
    schema: 'CustomerOrder',
    properties: [
        new OA\Property(property: 'id', type: 'integer', example: 123),
        new OA\Property(property: 'number', type: 'string', example: 'IAW-000123'),
        new OA\Property(property: 'status', type: 'object', nullable: true, properties: [
            new OA\Property(property: 'id', type: 'integer', example: 1),
            new OA\Property(property: 'name', type: 'string', example: 'pending'),
        ]),
        new OA\Property(property: 'subtotal', type: 'string', example: '13.50'),
        new OA\Property(property: 'discount', type: 'string', nullable: true, example: '0.00'),
        new OA\Property(property: 'service_charge', type: 'string', example: '0.00'),
        new OA\Property(property: 'meal_deal_service_charge', type: 'string', example: '0.00'),
        new OA\Property(property: 'delivery_fee', type: 'string', example: '0.00'),
        new OA\Property(property: 'total', type: 'string', example: '13.50'),
        new OA\Property(property: 'comments', type: 'string', nullable: true),
        new OA\Property(property: 'is_delivery', type: 'boolean', example: false),
        new OA\Property(property: 'is_reward', type: 'boolean', example: false, description: 'True once a reward or referral redemption has been applied to this order — lets a client tell a reward-redemption order apart from a regular purchase.'),
        new OA\Property(property: 'placed_at', type: 'string', format: 'date-time', nullable: true),
        new OA\Property(property: 'created_at', type: 'string', format: 'date-time', nullable: true),
        new OA\Property(property: 'updated_at', type: 'string', format: 'date-time', nullable: true),
        new OA\Property(property: 'delivery', type: 'object', nullable: true, properties: [
            new OA\Property(property: 'delivery_date', type: 'string', format: 'date'),
            new OA\Property(property: 'window_start_at', type: 'string', format: 'date-time'),
            new OA\Property(property: 'window_end_at', type: 'string', format: 'date-time'),
            new OA\Property(property: 'address', type: 'string'),
            new OA\Property(property: 'delivery_instructions', type: 'string', nullable: true),
            new OA\Property(property: 'status', type: 'string'),
        ]),
        new OA\Property(property: 'order_items', type: 'array', items: new OA\Items(
            properties: [
                new OA\Property(property: 'id', type: 'integer'),
                new OA\Property(property: 'item_id', type: 'integer'),
                new OA\Property(property: 'order_meal_deal_id', type: 'integer', nullable: true, description: 'Set when this line is a Meal Deal\'s own underlying item — the matching entry\'s id in the sibling meal_deals array. Null for an a-la-carte line.'),
                new OA\Property(property: 'item', type: 'object', nullable: true, properties: [
                    new OA\Property(property: 'id', type: 'integer'),
                    new OA\Property(property: 'name', type: 'string'),
                ]),
                new OA\Property(property: 'price', type: 'string'),
                new OA\Property(property: 'quantity', type: 'integer'),
                new OA\Property(property: 'comment', type: 'string', nullable: true),
                new OA\Property(property: 'line_total', type: 'number', format: 'float'),
                new OA\Property(property: 'is_reward_item', type: 'boolean', example: false),
                new OA\Property(property: 'reward_discount_amount', type: 'string', nullable: true, example: '12.50', description: 'What this line would have cost had it not been redeemed for free. Null for a non-reward line.'),
                new OA\Property(property: 'reward_type', type: 'string', nullable: true, enum: ['purchase', 'referral'], description: 'Which kind of reward paid for this line. Null for a non-reward line.'),
                new OA\Property(property: 'options', type: 'array', items: new OA\Items(
                    properties: [
                        new OA\Property(property: 'option_value_id', type: 'integer'),
                        new OA\Property(property: 'name', type: 'string', nullable: true),
                        new OA\Property(property: 'price', type: 'string'),
                        new OA\Property(property: 'qty', type: 'integer', nullable: true),
                    ]
                )),
            ]
        )),
        new OA\Property(property: 'meal_deals', type: 'array', items: new OA\Items(ref: '#/components/schemas/PurchasedMealDeal')),
    ]
)]
#[OA\Schema(
    schema: 'RewardProgram',
    properties: [
        new OA\Property(property: 'id', type: 'integer', example: 1),
        new OA\Property(property: 'name', type: 'string', example: 'Buy 6 Wraps, Get 1 Free Wrap'),
        new OA\Property(property: 'is_active', type: 'boolean', example: true),
        new OA\Property(property: 'earn_category_id', type: 'integer', example: 1),
        new OA\Property(property: 'qualifying_item_quantity_required', type: 'integer', example: 6),
        new OA\Property(property: 'reward_category_id', type: 'integer', example: 1),
        new OA\Property(property: 'reward_quantity', type: 'integer', example: 1),
        new OA\Property(property: 'starts_at', type: 'string', format: 'date-time', nullable: true),
        new OA\Property(property: 'ends_at', type: 'string', format: 'date-time', nullable: true),
        new OA\Property(property: 'created_by_user_id', type: 'integer', nullable: true, example: 1),
        new OA\Property(property: 'earn_category', ref: '#/components/schemas/Category'),
        new OA\Property(property: 'reward_category', ref: '#/components/schemas/Category'),
        new OA\Property(property: 'created_at', type: 'string', format: 'date-time'),
        new OA\Property(property: 'updated_at', type: 'string', format: 'date-time'),
    ]
)]
#[OA\Schema(
    schema: 'CustomerRewardProgramSummary',
    properties: [
        new OA\Property(property: 'program_id', type: 'integer', example: 1),
        new OA\Property(property: 'name', type: 'string', example: 'Buy 6 Wraps, Get 1 Free Wrap'),
        new OA\Property(property: 'earn_category', type: 'object', nullable: true, properties: [
            new OA\Property(property: 'id', type: 'integer', example: 1),
            new OA\Property(property: 'name', type: 'string', example: 'Wraps'),
        ]),
        new OA\Property(property: 'reward_category', type: 'object', nullable: true, properties: [
            new OA\Property(property: 'id', type: 'integer', example: 1),
            new OA\Property(property: 'name', type: 'string', example: 'Wraps'),
        ]),
        new OA\Property(property: 'qualifying_item_quantity_required', type: 'integer', example: 6),
        new OA\Property(property: 'reward_quantity', type: 'integer', example: 1),
        new OA\Property(property: 'progress_quantity', type: 'integer', example: 4),
        new OA\Property(property: 'rewards_available', type: 'integer', example: 0),
        new OA\Property(property: 'lifetime_qualifying_quantity', type: 'integer', example: 16),
        new OA\Property(property: 'lifetime_rewards_earned', type: 'integer', example: 2),
        new OA\Property(property: 'lifetime_rewards_redeemed', type: 'integer', example: 1),
    ]
)]
#[OA\Schema(
    schema: 'CustomerRewardSummary',
    properties: [
        new OA\Property(property: 'rewards_enabled', type: 'boolean', example: true),
        new OA\Property(
            property: 'programs',
            type: 'array',
            items: new OA\Items(ref: '#/components/schemas/CustomerRewardProgramSummary')
        ),
        new OA\Property(property: 'purchase_loyalty', type: 'object', properties: [
            new OA\Property(
                property: 'programs',
                type: 'array',
                items: new OA\Items(ref: '#/components/schemas/CustomerRewardProgramSummary')
            ),
        ]),
        new OA\Property(property: 'referral_loyalty', type: 'object', nullable: true, properties: [
            new OA\Property(property: 'program_id', type: 'integer', example: 1),
            new OA\Property(property: 'name', type: 'string', example: 'Referral Loyalty'),
            new OA\Property(property: 'code', type: 'string', example: 'SUNRA482'),
            new OA\Property(property: 'share_url', type: 'string', example: 'https://itsawrap.ai/ref/SUNRA482'),
            new OA\Property(property: 'reward_category', type: 'object', nullable: true, properties: [
                new OA\Property(property: 'id', type: 'integer', example: 1),
                new OA\Property(property: 'name', type: 'string', example: 'Wraps'),
            ]),
            new OA\Property(property: 'required_referrals', type: 'integer', example: 6),
            new OA\Property(property: 'qualified_referrals', type: 'integer', example: 3),
            new OA\Property(property: 'progress_quantity', type: 'integer', example: 3),
            new OA\Property(property: 'rewards_available', type: 'integer', example: 0),
            new OA\Property(property: 'lifetime_qualified_referrals', type: 'integer', example: 3),
            new OA\Property(property: 'lifetime_rewards_earned', type: 'integer', example: 0),
            new OA\Property(property: 'lifetime_rewards_redeemed', type: 'integer', example: 0),
        ]),
        new OA\Property(property: 'referral_welcome_rewards', type: 'array', items: new OA\Items(type: 'object', properties: [
            new OA\Property(property: 'id', type: 'integer', example: 1),
            new OA\Property(property: 'program_id', type: 'integer', example: 1),
            new OA\Property(property: 'program_name', type: 'string', example: 'Referral Loyalty'),
            new OA\Property(property: 'category', type: 'object', nullable: true, properties: [
                new OA\Property(property: 'id', type: 'integer'),
                new OA\Property(property: 'name', type: 'string'),
            ]),
            new OA\Property(property: 'item', type: 'object', nullable: true, properties: [
                new OA\Property(property: 'id', type: 'integer'),
                new OA\Property(property: 'name', type: 'string'),
            ]),
            new OA\Property(property: 'quantity', type: 'integer', example: 1),
            new OA\Property(property: 'redeemed_quantity', type: 'integer', example: 0),
            new OA\Property(property: 'rewards_available', type: 'integer', example: 1),
        ])),
        new OA\Property(property: 'total_rewards_available', type: 'integer', example: 1),
    ]
)]
#[OA\Schema(
    schema: 'RewardLedgerEntry',
    properties: [
        new OA\Property(property: 'id', type: 'integer', example: 1),
        new OA\Property(property: 'customer_id', type: 'integer', example: 1),
        new OA\Property(property: 'reward_program_id', type: 'integer', example: 1),
        new OA\Property(property: 'order_id', type: 'integer', nullable: true, example: 10),
        new OA\Property(property: 'order_item_id', type: 'integer', nullable: true, example: 20),
        new OA\Property(property: 'reverses_ledger_entry_id', type: 'integer', nullable: true, example: null),
        new OA\Property(property: 'type', type: 'string', enum: ['earned_progress', 'redeemed', 'reversed', 'adjusted', 'expired'], example: 'redeemed'),
        new OA\Property(property: 'progress_delta', type: 'integer', example: 0),
        new OA\Property(property: 'rewards_delta', type: 'integer', example: -1),
        new OA\Property(property: 'reason', type: 'string', nullable: true, example: 'reward_redemption'),
        new OA\Property(property: 'metadata', type: 'object', nullable: true),
        new OA\Property(property: 'created_by_user_id', type: 'integer', nullable: true, example: 1),
        new OA\Property(property: 'created_at', type: 'string', format: 'date-time'),
        new OA\Property(property: 'updated_at', type: 'string', format: 'date-time'),
    ]
)]
#[OA\Schema(
    schema: 'Bundle',
    properties: [
        new OA\Property(property: 'id', type: 'integer', example: 1),
        new OA\Property(property: 'name', type: 'string', example: 'Wrap + Fries + Drink'),
        new OA\Property(property: 'description', type: 'string', nullable: true, example: 'A complete lunch bundle.'),
        new OA\Property(property: 'starts_at', type: 'string', format: 'date-time', nullable: true),
        new OA\Property(property: 'ends_at', type: 'string', format: 'date-time', nullable: true),
        new OA\Property(property: 'is_active', type: 'boolean', example: true),
        new OA\Property(property: 'sort_order', type: 'integer', example: 1),
        new OA\Property(property: 'featured_image_url', type: 'string', nullable: true, example: 'https://itsawrap.ai/storage/media-library/wrap-bundle.jpg'),
        new OA\Property(property: 'regular_price', description: 'What the bundle contents cost ordered individually.', type: 'number', format: 'float', example: 18.50),
        new OA\Property(property: 'bundle_price', description: 'Fixed price of the offer attached to this bundle, when one is live.', type: 'number', format: 'float', nullable: true, example: 15),
        new OA\Property(property: 'savings', type: 'number', format: 'float', nullable: true, example: 3.50),
        new OA\Property(property: 'items', type: 'array', items: new OA\Items(ref: '#/components/schemas/BundleItem')),
    ]
)]
#[OA\Schema(
    schema: 'BundleItem',
    properties: [
        new OA\Property(property: 'id', type: 'integer', example: 10),
        new OA\Property(property: 'item_id', type: 'integer', example: 5),
        new OA\Property(property: 'name', type: 'string', nullable: true, example: 'Chicken Wrap'),
        new OA\Property(property: 'item_name', type: 'string', nullable: true, example: 'Chicken Wrap'),
        new OA\Property(property: 'category', type: 'object', nullable: true, properties: [
            new OA\Property(property: 'id', type: 'integer', example: 1),
            new OA\Property(property: 'name', type: 'string', example: 'Wraps'),
        ]),
        new OA\Property(property: 'quantity', type: 'integer', example: 1),
        new OA\Property(property: 'sort_order', type: 'integer', example: 0),
        new OA\Property(property: 'unit_price', type: 'number', format: 'float', nullable: true, example: 10),
        new OA\Property(property: 'price_override', type: 'number', format: 'float', nullable: true, example: 9),
        new OA\Property(property: 'label_override', type: 'string', nullable: true, example: 'Half wrap'),
        new OA\Property(property: 'line_total', description: 'Item cost plus its preset options, times quantity.', type: 'number', format: 'float', example: 13),
        new OA\Property(property: 'option_values', type: 'array', items: new OA\Items(
            properties: [
                new OA\Property(property: 'id', type: 'integer', example: 100),
                new OA\Property(property: 'item_option_id', type: 'integer', example: 20),
                new OA\Property(property: 'item_option_value_id', description: 'The row tying this value to the item; needed to place it in a cart.', type: 'integer', nullable: true, example: 1744),
                new OA\Property(property: 'option_id', type: 'integer', nullable: true, example: 3),
                new OA\Property(property: 'option_name', type: 'string', nullable: true, example: 'Sauce'),
                new OA\Property(property: 'option_value_id', type: 'integer', example: 30),
                new OA\Property(property: 'name', type: 'string', nullable: true, example: 'BBQ'),
                new OA\Property(property: 'primary_image_url', type: 'string', nullable: true, example: 'https://itsawrap.ai/storage/media-library/bbq.jpg'),
                new OA\Property(property: 'primary_media', ref: '#/components/schemas/PrimaryMedia', nullable: true),
                new OA\Property(property: 'quantity', type: 'integer', example: 1),
                new OA\Property(property: 'parent_option_value_id', type: 'integer', nullable: true, example: null),
                new OA\Property(property: 'price_override', type: 'number', format: 'float', nullable: true, example: null),
                new OA\Property(property: 'price', description: 'Effective price: the override when set, otherwise the item option value price.', type: 'number', format: 'float', example: 1.50),
            ],
            type: 'object'
        )),
    ]
)]
#[OA\Schema(
    schema: 'Offer',
    properties: [
        new OA\Property(property: 'id', type: 'integer', example: 1),
        new OA\Property(property: 'name', type: 'string', example: 'Get 10% off Rice Bowls'),
        new OA\Property(property: 'description', type: 'string', nullable: true, example: 'Limited time rice bowl discount.'),
        new OA\Property(property: 'offer_type', type: 'string', enum: ['percentage_discount', 'fixed_discount', 'buy_x_get_y', 'spend_x_get_y', 'bundle_fixed_price'], example: 'percentage_discount'),
        new OA\Property(property: 'discount_type', type: 'string', enum: ['percent', 'fixed_amount', 'free_item', 'fixed_price'], example: 'percent'),
        new OA\Property(property: 'discount_value', type: 'number', format: 'float', nullable: true, example: 10),
        new OA\Property(property: 'minimum_subtotal', type: 'number', format: 'float', nullable: true, example: 20),
        new OA\Property(property: 'required_quantity', type: 'integer', nullable: true, example: 6),
        new OA\Property(property: 'reward_quantity', type: 'integer', nullable: true, example: 1),
        new OA\Property(property: 'bundle', ref: '#/components/schemas/Bundle', nullable: true),
        new OA\Property(property: 'bundle_items', type: 'array', items: new OA\Items(
            properties: [
                new OA\Property(property: 'id', type: 'integer', example: 10),
                new OA\Property(property: 'item_id', type: 'integer', example: 5),
                new OA\Property(property: 'name', type: 'string', example: 'Chicken Wrap'),
                new OA\Property(property: 'quantity', type: 'integer', example: 1),
            ],
            type: 'object'
        )),
        new OA\Property(property: 'starts_at', type: 'string', format: 'date-time', nullable: true),
        new OA\Property(property: 'ends_at', type: 'string', format: 'date-time', nullable: true),
        new OA\Property(property: 'is_stackable', type: 'boolean', example: false),
        new OA\Property(property: 'priority', type: 'integer', example: 10),
        new OA\Property(property: 'featured_image_url', type: 'string', nullable: true, example: 'https://itsawrap.ai/storage/media-library/rice-bowls.jpg'),
        new OA\Property(property: 'qualifying_category', type: 'object', nullable: true, properties: [
            new OA\Property(property: 'id', type: 'integer', example: 1),
            new OA\Property(property: 'name', type: 'string', example: 'Rice Bowls'),
        ]),
        new OA\Property(property: 'qualifying_item', type: 'object', nullable: true, properties: [
            new OA\Property(property: 'id', type: 'integer', example: 10),
            new OA\Property(property: 'name', type: 'string', example: 'Chicken Rice Bowl'),
        ]),
        new OA\Property(property: 'reward_category', type: 'object', nullable: true, properties: [
            new OA\Property(property: 'id', type: 'integer', example: 2),
            new OA\Property(property: 'name', type: 'string', example: 'Sides'),
        ]),
        new OA\Property(property: 'reward_item', type: 'object', nullable: true, properties: [
            new OA\Property(property: 'id', type: 'integer', example: 20),
            new OA\Property(property: 'name', type: 'string', example: 'Plantain Side'),
        ]),
    ]
)]
#[OA\Schema(
    schema: 'PushSubscription',
    properties: [
        new OA\Property(property: 'id', type: 'integer', example: 1),
        new OA\Property(property: 'user_id', type: 'integer', example: 1),
        new OA\Property(property: 'provider', type: 'string', example: 'firebase'),
        new OA\Property(property: 'platform', type: 'string', enum: ['ios', 'android', 'web'], example: 'ios'),
        new OA\Property(property: 'app_context', type: 'string', enum: ['pos', 'admin', 'customer'], example: 'pos'),
        new OA\Property(property: 'device_name', type: 'string', nullable: true, example: 'Kitchen iPad'),
        new OA\Property(property: 'personal_access_token_id', type: 'integer', nullable: true, example: 10),
        new OA\Property(property: 'last_seen_at', type: 'string', format: 'date-time', nullable: true),
        new OA\Property(property: 'revoked_at', type: 'string', format: 'date-time', nullable: true),
        new OA\Property(property: 'created_at', type: 'string', format: 'date-time'),
        new OA\Property(property: 'updated_at', type: 'string', format: 'date-time'),
    ]
)]
#[OA\Schema(
    schema: 'Payment',
    properties: [
        new OA\Property(property: 'id', type: 'integer', example: 1),
        new OA\Property(property: 'order_id', type: 'integer', example: 1),
        new OA\Property(property: 'payment_method', type: 'string', example: 'cash'),
        new OA\Property(property: 'amount', type: 'number', format: 'float', example: 28.13),
        new OA\Property(property: 'reference', type: 'string', nullable: true),
        new OA\Property(property: 'created_at', type: 'string', format: 'date-time'),
        new OA\Property(property: 'updated_at', type: 'string', format: 'date-time'),
    ]
)]
#[OA\Schema(
    schema: 'Tip',
    properties: [
        new OA\Property(property: 'id', type: 'integer', example: 1),
        new OA\Property(property: 'order_id', type: 'integer', example: 1),
        new OA\Property(property: 'cash_session_id', type: 'integer', nullable: true),
        new OA\Property(property: 'amount', type: 'number', format: 'float', example: 5.00),
        new OA\Property(property: 'payment_method', type: 'string', example: 'cash'),
        new OA\Property(property: 'created_at', type: 'string', format: 'date-time'),
        new OA\Property(property: 'updated_at', type: 'string', format: 'date-time'),
    ]
)]
#[OA\Schema(
    schema: 'Withdrawal',
    properties: [
        new OA\Property(property: 'id', type: 'integer', example: 1),
        new OA\Property(property: 'cash_session_id', type: 'integer', example: 1),
        new OA\Property(property: 'user_id', type: 'integer', example: 1),
        new OA\Property(property: 'amount', type: 'number', format: 'float', example: 50.00),
        new OA\Property(property: 'reason', type: 'string', nullable: true, example: 'Bank deposit'),
        new OA\Property(property: 'created_at', type: 'string', format: 'date-time'),
        new OA\Property(property: 'updated_at', type: 'string', format: 'date-time'),
    ]
)]
#[OA\Schema(
    schema: 'Setting',
    properties: [
        new OA\Property(property: 'id', type: 'integer', example: 1),
        new OA\Property(property: 'key', type: 'string', example: 'store_name'),
        new OA\Property(property: 'value', type: 'string', example: "It's A Wrap"),
        new OA\Property(property: 'created_at', type: 'string', format: 'date-time'),
        new OA\Property(property: 'updated_at', type: 'string', format: 'date-time'),
    ]
)]
#[OA\Schema(
    schema: 'Branch',
    properties: [
        new OA\Property(property: 'id', type: 'integer', example: 1),
        new OA\Property(property: 'name', type: 'string', example: 'Downtown'),
        new OA\Property(property: 'address', type: 'string', nullable: true),
        new OA\Property(property: 'phone', type: 'string', nullable: true),
        new OA\Property(property: 'active', type: 'boolean', example: true),
        new OA\Property(property: 'created_at', type: 'string', format: 'date-time'),
        new OA\Property(property: 'updated_at', type: 'string', format: 'date-time'),
    ]
)]
#[OA\Schema(
    schema: 'User',
    properties: [
        new OA\Property(property: 'id', type: 'integer', example: 1),
        new OA\Property(property: 'username', type: 'string', example: 'johndoe'),
        new OA\Property(property: 'name', type: 'string', example: 'John Doe'),
        new OA\Property(property: 'pin', type: 'string', example: '1234'),
        new OA\Property(property: 'role_id', type: 'integer', example: 2),
        new OA\Property(property: 'branch_id', type: 'integer', nullable: true),
        new OA\Property(property: 'active', type: 'boolean', example: true),
        new OA\Property(property: 'created_at', type: 'string', format: 'date-time'),
        new OA\Property(property: 'updated_at', type: 'string', format: 'date-time'),
    ]
)]
class Schemas
{
    // This class exists only to hold OpenAPI schema definitions
}
