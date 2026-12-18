# API Reference for Developers and AI Agents

Generated for the Laravel app at the repository root. Use this as a high-signal guide to the JSON API and data model. The runtime source of truth remains `routes/api.php`, API controllers under `app/Http/Controllers/Api`, request classes under `app/Http/Requests/Api`, Eloquent models under `app/Models`, and generated OpenAPI JSON at `storage/api-docs/api-docs.json`.

## API Basics

- Base API prefix: `/api`.
- Body format: JSON unless an endpoint explicitly says otherwise.
- Authenticated API auth: Laravel Sanctum Bearer token.
- Login: `POST /api/login` returns a token. Send it as `Authorization: Bearer <token>`.
- Admin CMS routes use web sessions and are not the same auth surface as this API.
- Public guest routes are intentionally separate from staff/POS routes.
- Staff routes require `auth:sanctum` plus `staff` middleware.
- Delivery workflow routes under `/api/driver/*`, `GET /api/delivery-windows/today`, and `GET /api/delivery-windows/{deliveryWindow}/orders` require `auth:sanctum` plus `staff-or-driver` middleware. The `/api/driver/*` prefix is retained for existing mobile clients. Staff and drivers can also read `/api/statuses`.
- Customer self-service routes under `/api/me/*` require `auth:sanctum` plus `customer` middleware.
- Ingredient and allergen reads under `/api/ingredients*` and `/api/allergens*` require `auth:sanctum` but accept any authenticated role. Their `/api/guest/*` counterparts are public.
- `GET /api/items` and `GET /api/items/{item}` accept any authenticated role; item mutations still require `staff` middleware.

## Media Object Convention

Several menu/catalog models use Plank Mediable with tag `primary_image`.

Media-aware API responses expose:

```json
{
  "primary_image_url": "https://example.test/storage/media-library/file.jpg",
  "primary_media": {
    "id": 10,
    "basename": "file.jpg",
    "filename": "file",
    "extension": "jpg",
    "mime_type": "image/jpeg",
    "aggregate_type": "image",
    "size": 12345,
    "url": "https://example.test/storage/media-library/file.jpg",
    "preview_url": "https://example.test/storage/media-library/file.jpg",
    "alt": ""
  }
}
```

Write APIs that accept `media_id` sync that media as `primary_image`. Passing no `media_id` usually leaves existing media unchanged on API update; passing `media_id: null` or an empty value clears it where controller code checks for the key.

Media-aware models:

- `Category`
- `Item`
- `Option`
- `OptionValue`
- `Bundle`
- `Offer`

## Auth and User Endpoints

### `POST /api/login`

Public. Authenticates staff/customer credentials and returns a Sanctum token. Send either `username` or `email` with the password and device name. The `username` field also accepts an email address for clients with one login field. Supplying both fields returns `422`.

Request:

```json
{
  "username": "admin",
  "password": "password",
  "device_name": "Flutter POS App"
}
```

Email request example:

```json
{
  "email": "driver@example.com",
  "password": "password",
  "device_name": "Driver Mobile App"
}
```

### `POST /api/logout`

Authenticated. Deletes the current access token.

### `GET /api/user`

Authenticated. Returns the current authenticated user.

### Staff user management

Staff-only:

- `GET /api/users`
- `GET /api/users/{role}` lists users with a role code such as `driver` or `staff`. Numeric paths remain individual user IDs; an unknown role code returns `404`.
- `POST /api/users`
- `GET /api/users/{user}`
- `PUT|PATCH /api/users/{user}`
- `DELETE /api/users/{user}`
- `GET /api/users/username-exists?username=...`
- `GET /api/users/email-exists?email=...`

User create/update fields commonly include identity fields, username/email, password, and `role_id`. See `App\Http\Controllers\Api\UserController` for exact validation.

## Public Guest Endpoints

These do not require Bearer auth.

### `GET /api/guest/menu`

Returns active storefront menu data: categories, items, options, option values, taxes, media objects, dependencies, bundles/offers as supported by the presenter. Use this for guest ordering UI.

Category objects include the boolean `menu_visibility` field. The endpoint returns the field as stored; menu clients should use it to decide whether to display a category.

### Ingredients and allergens

Public, read-only routes:

- `GET /api/guest/ingredients`
- `GET /api/guest/ingredients/{ingredient}`
- `GET /api/guest/allergens`
- `GET /api/guest/allergens/{allergen}`

These list endpoints return arrays ordered by `name`; detail endpoints return one object by numeric ID. Public routes return only active records. An ingredient's nested `allergens` array also contains only active allergens on these routes. An unknown or inactive detail record returns `404`. The routes use the guest menu's 120 requests/minute throttle and can return `429`.

Sanctum-authenticated versions, available to every authenticated role:

- `GET /api/ingredients`
- `GET /api/ingredients/{ingredient}`
- `GET /api/allergens`
- `GET /api/allergens/{allergen}`

Authenticated reads include active and inactive records, including inactive allergens nested under ingredients. Missing Bearer auth returns `401`; an unknown ID returns `404`. These routes do not create, update, or delete records.

Ingredient response example:

```json
{
  "id": 7,
  "name": "cheese",
  "displayname": "Cheese",
  "description": "Cheddar cheese",
  "active": true,
  "allergens": [
    { "id": 2, "name": "milk", "displayname": "Milk", "description": "Dairy allergen", "active": true }
  ]
}
```

Allergen responses contain `id`, `name`, `displayname`, `description`, and `active`; they do not nest ingredients. Collection endpoints return `[]` when no records match.

### Popular items by category

- Public: `GET /api/guest/categories/{category}/popular-items?limit=10`
- Authenticated (Sanctum Bearer token, any role): `GET /api/categories/{category}/popular-items?limit=10`

Both endpoints return the same array of menu item objects, sorted by `units_sold` descending, then item ID ascending. Each item includes `units_sold` alongside its usual item, category, image, tax, and option data. `limit` defaults to 10 and accepts integers from 1 to 50. Only items with sales are returned; an available category with no sales returns `[]`.

`units_sold` is the sum of `order_items.quantity` across completed or delivered orders. Cancelled, pending, soft-deleted, and reward-item quantities do not count. Rankings use each item's current category. Only active, menu-visible items in an active, menu-visible category can be returned. Unknown or unavailable categories return `404`; an invalid limit returns `422`. The public route uses the same 120/min throttle as the guest menu and can return `429`.

Each returned item also includes the structured `ingredients` array described under Items below.

Example response:

```json
[
  { "id": 12, "name": "Fries", "category_id": 3, "units_sold": 184, "primary_image_url": null },
  { "id": 19, "name": "Coleslaw", "category_id": 3, "units_sold": 97, "primary_image_url": null }
]
```

### `GET /api/guest/settings/{key}`

Returns one customer-safe setting without requiring Bearer authentication. The response intentionally contains only the setting value; it does not expose the setting id, timestamps, or the full settings collection.

Public setting keys:

- `service_charge`
- `delivery_fee`
- `open_time`
- `close_time`
- `business_phone`
- `business_address`
- `currency`
- `selected_branch_id`

Example request:

```http
GET /api/guest/settings/delivery_fee
```

Example response:

```json
{
  "value": "3.50"
}
```

Returns `404` when the key is not public, does not exist, or has no value. Do not use the staff-only `/api/settings` collection from customer applications.

### `GET /api/guest/store-status`

Returns the current storefront availability and whether the selected branch has an open cash session. This endpoint is public and exposes no cash totals or session details.

Optional query parameter:

- `branch_id`: integer branch id to check. When omitted, the endpoint checks the branch named `Main`.

Example request:

```http
GET /api/guest/store-status?branch_id=2
```

Example response:

```json
{
  "branch_id": 2,
  "is_open": true,
  "cash_session_open": true,
  "open_time": "11:00:00",
  "close_time": "21:30:00"
}
```

`is_open` is `true` only when the request is within the configured opening hours and the selected branch has an open cash session. `cash_session_open` reports the cash-session condition independently, so it can remain `true` outside opening hours. When no `branch_id` is supplied and no `Main` branch exists, `branch_id` is `null` and both status booleans are `false`. An unknown `branch_id` returns `422`.

### `GET /api/guest/sliders/{slug}`

Returns one published hero slider by slug. This endpoint is public and does not require Bearer authentication.

Behavior:

- Only returns a slider when the slider itself is active.
- Only active slides are included.
- Slides default to `visible_to: all` and appear for both clients. Slides marked `mobile` or `browser` appear only for that client. Mobile apps request their slides with `?client=mobile`; a mobile browser still uses `browser` unless it explicitly sends `client=mobile`.
- `client` accepts only `browser` or `mobile`; other values return `422`.
- Slides and their buttons are ordered by `sort_order`, then by `id`.
- Returns `404` when the slug is unknown or the matching slider is inactive.
- Hero images use the `hero_image` media tag. `media` is `null` when a slide has no image.
- `heading` is `null` when a slide has no heading.

Example request:

```http
GET /api/guest/sliders/homepage-main
```

Mobile app request: `GET /api/guest/sliders/homepage-main?client=mobile`

Example response:

```json
{
  "id": 1,
  "name": "Homepage Main Carousel",
  "slug": "homepage-main",
  "is_active": true,
  "autoplay": true,
  "autoplay_interval_ms": 5000,
  "slides": [
    {
      "id": 10,
      "sort_order": 0,
      "is_active": true,
      "visible_to": "all",
      "badge": "Featured special",
      "heading": "Taste the authentic wrap",
      "body": "Fresh ingredients wrapped daily.",
      "text_alignment": "left",
      "overlay_color": "#000000",
      "overlay_opacity": 45,
      "transition": "fade",
      "transition_ms": 500,
      "media": {
        "id": 25,
        "basename": "hero-wrap.jpg",
        "filename": "hero-wrap",
        "extension": "jpg",
        "mime_type": "image/jpeg",
        "aggregate_type": "image",
        "size": 240000,
        "size_label": "234.38 KB",
        "width": 1920,
        "height": 1080,
        "dimensions_label": "1920 x 1080 px",
        "url": "https://example.test/storage/media-library/hero-wrap.jpg",
        "preview_url": "https://example.test/storage/media-library/hero-wrap.jpg",
        "alt": ""
      },
      "buttons": [
        {
          "id": 100,
          "sort_order": 0,
          "label": "Order Now",
          "url": "/order",
          "style": "solid"
        },
        {
          "id": 101,
          "sort_order": 1,
          "label": "View Menu",
          "url": "/menu",
          "style": "outline"
        }
      ]
    }
  ]
}
```

Supported slide values:

- `text_alignment`: `left`, `center`, or `right`.
- `transition`: `fade`, `slide-left`, or `slide-right`.
- Button `style`: `solid` or `outline`.
- Each slide supports at most two buttons.

The admin builder uses session-authenticated web routes rather than Sanctum: `GET /admin/hero-sliders` loads the builder and `PUT /admin/hero-sliders/{slider}` replaces the slider document. These routes are CMS integration points and are not public API endpoints.

### `GET /api/guest/bundles`

Returns currently active, orderable bundles.

### `GET /api/guest/offers`

Returns currently active customer-facing offers.

### `GET /api/guest/meal-deals`

Returns available Meal Deals and the item/option structure needed to build a client-side deal customizer. The authenticated customer equivalent is `GET /api/me/meal-deals`.

Each entry in `eligible_items[*].item_options` is a Meal Deal selection group. Use its `meal_deal_key` as a key in the order or quote `selections` object. A value in `item_option_values` may contain `option_dependency`; when it is not `null`, selecting that parent value should reveal `option_dependency.child_option`.

For each eligible item's top-level selection group, `item_option_values[*].price` is the amount added to the Meal Deal base price for that choice. `regular_price` is its normal price for that item (from `item_option_values.price`, falling back to `option_values.price` when the item has no matching option value). `savings` is `max(0, regular_price - price)` when an explicit Meal Deal price was configured; otherwise it is `0`. Prices and savings are per unit. The optional `selection_groups[*].prices` map exposes configured Meal Deal prices keyed by option-value ID, but clients should display the resolved prices under `eligible_items` for the chosen item. `marketing_max_saving` remains a separate, manually configured callout.

Example dependency shape for Steak -> Temperature:

```json
{
  "meal_deal_key": "option_4",
  "option": {
    "name": "Protein",
    "title": "Protein"
  },
  "item_option_values": [
    {
      "choice_id": 12,
      "option_value": {
        "id": 12,
        "name": "Steak"
      },
      "price": 11,
      "regular_price": 12,
      "savings": 1,
      "option_dependency": {
        "parent_option_value_id": 12,
        "child_option": {
          "meal_deal_key": "dependency_option_4_12_8",
          "option_id": 8,
          "option": {
            "name": "temperature",
            "title": "Temperature"
          },
          "required": false,
          "min": 0,
          "max": 1,
          "type": "single",
          "item_option_values": [
            {
              "choice_id": 30,
              "option_value": {
                "id": 30,
                "name": "Medium rare"
              },
              "price": 1.5
            }
          ]
        }
      }
    }
  ]
}
```

Dependency behavior:

- `option_dependency` is `null` for choices that do not trigger another option.
- Show the child option only while its parent `choice_id` is selected.
- Use `child_option.meal_deal_key` as a second key in `selections`.
- The dependent value is optional and single-select (`min: 0`, `max: 1`).
- The server rejects a dependent selection when its parent choice is not selected.
- Dependent value prices are included in the server-calculated extras price.

### `POST /api/guest/meal-deals/quote`

Validates and prices Meal Deal selections. The authenticated customer equivalent is `POST /api/me/meal-deals/quote`.

```json
{
  "meal_deals": [
    {
      "meal_deal_id": 1,
      "item_id": 5,
      "quantity": 1,
      "selections": {
        "option_4": [12],
        "dependency_option_4_12_8": [30]
      }
    }
  ]
}
```

The response includes `meal_deals[*].base_price`, `extras_price`, and `option_savings` per Meal Deal unit. Selected top-level option choices in `meal_deals[*].selections` include their charged `price`, `regular_price`, and `savings`. The top-level `option_savings` totals the savings on explicitly priced option choices across all quoted quantities. An explicit deal price of `0` is valid; choices without an override keep their existing included-or-regular group pricing. `option_savings` is not a comparison of the entire Meal Deal with an à la carte meal.

The same `meal_deals` array can be included in guest or customer order creation. Selection keys map to arrays of item IDs or option-value IDs; clients do not submit prices. For a dependent option, submit the child value ID under the child option's `meal_deal_key`; the server persists its `parent_option_value_id` on the resulting order item option. Guest and customer order responses include `meal_deals[*].option_savings` per unit. Guest order responses also expose the purchase-time `selections` snapshot with charged price, regular price, and savings for selected top-level option choices.

### `GET /api/guest/delivery-windows/today`

Returns delivery windows for today in restaurant timezone, with availability flags.

### `POST /api/guest/customers`

Creates a guest customer and tags it with `source = guest-web`.

Optional customer profile fields are `gender`, `address`, `city`, `state`, `zip_code`, `latitude`, `longitude`, `country`, and `dob` (`YYYY-MM-DD`). Coordinates must be within geographic ranges; dates of birth cannot be in the future. These fields are stored on `customers`, not `users`.

Typical request:

```json
{
  "name": "Alex Carter",
  "email": "alex@example.com",
  "phone": "+12645551234"
}
```

### `POST /api/guest/register`

Registers a customer account and returns a customer token.

Request:

```json
{
  "firstname": "Alex",
  "lastname": "Carter",
  "email": "alex@example.com",
  "password": "password",
  "password_confirmation": "password",
  "device_name": "Guest Web",
  "phone": "+12645551234",
  "referral_code": "ABCD1234"
}
```

`referral_code` is optional. When supplied, referral attribution and reward progress are handled by referral services.

The same optional customer profile fields accepted by `POST /api/guest/customers` can be included here. Registration creates a `users` account and a linked `customers` record in one transaction.

### `POST /api/guest/orders`

Creates a guest web order. Guest order behavior differs from POS order creation:

- Customer must be a guest customer.
- Order `source` is `guest-web`.
- Order status defaults to pending when available.
- `session_id` is `null`.
- Cash session totals are not mutated.
- Supports idempotency using `Idempotency-Key` header or request body `idempotency_key`.

Common request shape:

```json
{
  "customer_id": 1,
  "subtotal": 25.0,
  "tax": 0,
  "service_charge": 0,
  "total": 25.0,
  "is_delivery": false,
  "items": [
    {
      "item_id": 10,
      "quantity": 2,
      "price": 12.5,
      "note": "No onions",
      "participant_client_id": "person-0",
      "options": [
        {
          "option_value_id": 20,
          "price": 1.5,
          "qty": 1,
          "parent_option_value_id": null
        }
      ]
    }
  ],
  "participants": [
    {
      "client_id": "person-0",
      "name": "Alex"
    }
  ],
  "delivery": {
    "delivery_window_id": 1,
    "address_line_1": "1 Main St",
    "address_line_2": "",
    "city": "The Valley",
    "notes": "Call on arrival"
  }
}
```

### `GET /api/guest/orders/{number}`

Looks up a guest order status/detail response by public order number and valid lookup token where required by controller logic.

## Customer Self-Service Endpoints

Require customer token.

- `GET /api/me/profile` returns the authenticated user's name and linked customer profile fields.
- `PATCH /api/me/profile` updates the authenticated customer's name and/or customer profile fields.
- `PUT /api/me/password` changes the authenticated customer's password after verifying their current password.
- `GET /api/me/rewards` returns the authenticated customer's purchase/referral reward summary.
- `GET /api/me/referral-code` returns the customer's referral link/code data.

For referral reward progress, use `GET /api/me/rewards` with the customer's Sanctum bearer token. The values are nested under `referral_loyalty`:

```json
{
  "referral_loyalty": {
    "required_referrals": 6,
    "qualified_referrals": 3,
    "progress_quantity": 3,
    "rewards_available": 0,
    "reward_category": { "id": 1, "name": "Wraps" }
  }
}
```

`required_referrals` is the active program's threshold, `progress_quantity` is progress toward the next reward, and `reward_category` is the category eligible for the referrer reward. `qualified_referrals` is the current qualified total. `referral_loyalty` is `null` when no referral program is active. These fields are not returned by `GET /api/me/referral-code`, which supplies only the code and share URL.
- `GET /api/me/offers` returns active offers available to customers.
- `GET /api/me/bundles` returns active bundles.
- `GET /api/me/delivery-windows/today` returns customer delivery windows.
- `POST /api/me/orders` creates an order for the authenticated customer.

### Update customer profile

`PATCH /api/me/profile`

Send at least one field. Names are written to both the authenticated `users` row and its linked `customers` row; `name` on the customer row is regenerated from the first and last name. Phone is stored on the linked customer row.

The update also accepts `gender`, `address`, `city`, `state`, `zip_code`, `latitude`, `longitude`, `country`, and `dob` (`YYYY-MM-DD`). The response and `GET /api/me/profile` return these fields. A customer account without a linked `customers` row receives null profile fields until its first profile update or order.

```json
{
  "firstname": "Jordan",
  "lastname": "Baptiste",
  "phone": "+12645550199"
}
```

Successful response:

```json
{
  "firstname": "Jordan",
  "lastname": "Baptiste",
  "phone": "+12645550199"
}
```

Each field is optional when another field is present. `phone` may be `null` to clear it. The endpoint returns `422` when no update field is supplied.

### Update customer password

`PUT /api/me/password`

```json
{
  "current_password": "existing-password",
  "password": "new-password-456",
  "password_confirmation": "new-password-456"
}
```

The current password must match. The new password must be confirmed and contain at least eight characters. Validation failures return `422` without changing the password.

Customer order request is similar to guest order but identity is resolved from the token, not `customer_id`.

```json
{
  "subtotal": 25.0,
  "tax": 0,
  "service_charge": 0,
  "total": 25.0,
  "is_delivery": false,
  "items": [
    {
      "item_id": 10,
      "quantity": 1,
      "price": 12.5,
      "options": []
    }
  ]
}
```

## Staff Catalog Endpoints

Require a staff token except for the two item GET routes, which accept any Sanctum-authenticated role.

### Categories

- `GET /api/categories`
- `POST /api/categories`
- `GET /api/categories/{category}`
- `PUT|PATCH /api/categories/{category}`
- `DELETE /api/categories/{category}`

Create/update request:

```json
{
  "name": "Wraps",
  "description": "Menu wraps",
  "icon": "wrap-icon",
  "color": "#7c9a8a",
  "sort_order": 1,
  "menu_visibility": true
}
```

`menu_visibility` is optional on create/update, must be boolean when supplied, and defaults to `true` for newly created categories. Category list, detail, create, and update responses include the field. Responses also include `primary_media` and nested items where loaded.

### Items

- `GET /api/items?category_id=1&active=true` — any authenticated role
- `POST /api/items`
- `GET /api/items/{item}` — any authenticated role
- `PUT|PATCH /api/items/{item}`
- `DELETE /api/items/{item}`
- `POST /api/items/{item}/options`

Create/update request:

```json
{
  "name": "Chicken Wrap",
  "description": "Grilled chicken wrap",
  "cost": 12.5,
  "category_id": 1,
  "active": true,
  "media_id": 10,
  "image_path": null,
  "short_code": "CHKWRAP",
  "tax_ids": [1, 2]
}
```

`media_id` attaches the selected media as item `primary_image`.

The item GET routes return all items unless the list's optional `category_id` or `active` filter is supplied. They require a Bearer token but do not require the `staff` role. Create, update, delete, and option sync remain staff-only.

Item read responses from `GET /api/items`, `GET /api/items/{item}`, `GET /api/guest/menu`, and the guest/authenticated popular-items routes include an `ingredients` array. Each assigned ingredient contains its allergen objects. These item reads include assigned ingredients and their allergens regardless of each record's `active` value. The array is `[]` when an item has no assigned ingredients. `ingredients_text` preserves the older free-text `items.ingredients` column; the legacy free-text `allergens` field remains separate. Item create/update responses still use the original item shape.

Example item read fields:

```json
{
  "id": 12,
  "name": "Cheese Wrap",
  "ingredients_text": "Cheese, tortilla",
  "ingredients": [
    {
      "id": 7,
      "name": "cheese",
      "displayname": "Cheese",
      "description": "Cheddar cheese",
      "active": true,
      "allergens": [
        { "id": 2, "name": "milk", "displayname": "Milk", "description": "Dairy allergen", "active": true }
      ]
    }
  ]
}
```

### Sync item options

`POST /api/items/{item}/options`

Replaces all item option groups for an item. This is the high-level customizer sync endpoint.

Request:

```json
{
  "options": [
    {
      "option_id": 1,
      "sort_order": 1,
      "required": true,
      "type": null,
      "range": 0,
      "max": null,
      "min": null,
      "qty": null,
      "enable_qty": false,
      "values": [
        {
          "option_value_id": 1,
          "price": 0,
          "in_stock": true,
          "qty": null,
          "option_dependency_id": null,
          "dependency": {
            "child_option_id": 2,
            "child_values": [
              {
                "option_value_id": 3,
                "price": 1.5
              }
            ]
          }
        }
      ]
    }
  ]
}
```

Rules:

- `qty` on values is only allowed when parent item option has `enable_qty = true`.
- Nested `dependency` creates dependent item options and option dependency links.
- Existing item options for the item are deleted/recreated by this endpoint.

### Options

- `GET /api/options`
- `POST /api/options`
- `GET /api/options/{option}`
- `PUT|PATCH /api/options/{option}`
- `DELETE /api/options/{option}`

Create request:

```json
{
  "name": "Protein",
  "title": "Choose protein",
  "description": "Select a protein.",
  "media_id": 10,
  "values": [
    {
      "name": "Chicken",
      "price": 3,
      "media_id": 11
    }
  ]
}
```

Notes:

- `media_id` at root attaches media to `Option`.
- `values[*].media_id` attaches media to each created `OptionValue`.
- Responses include `primary_media` for both option and nested option values.

### Option values

- `GET /api/option-values?option_id=1`
- `POST /api/option-values`
- `GET /api/option-values/{option_value}`
- `PUT|PATCH /api/option-values/{option_value}`
- `DELETE /api/option-values/{option_value}`

Create/update request:

```json
{
  "option_id": 1,
  "name": "Large",
  "price": 2,
  "media_id": 11
}
```

`media_id` attaches media to `OptionValue` as `primary_image`.

### Item options

Kebab and snake aliases exist:

- `GET /api/item-options`
- `POST /api/item-options`
- `GET /api/item-options/{item_option}`
- `PUT|PATCH /api/item-options/{item_option}`
- `DELETE /api/item-options/{item_option}`
- `GET /api/item_options`
- `POST /api/item_options`
- `GET /api/item_options/{item_option}`
- `PUT|PATCH /api/item_options/{item_option}`
- `DELETE /api/item_options/{item_option}`

Create/update fields:

```json
{
  "item_id": 1,
  "option_id": 1,
  "sort_order": 1,
  "required": false,
  "type": null,
  "range": 0,
  "max": null,
  "min": null,
  "qty": null,
  "enable_qty": false
}
```

### Item option values

Kebab and snake aliases exist:

- `GET /api/item-option-values`
- `POST /api/item-option-values`
- `GET /api/item-option-values/{item_option_value}`
- `PUT|PATCH /api/item-option-values/{item_option_value}`
- `DELETE /api/item-option-values/{item_option_value}`
- `GET /api/item_option_values`
- `POST /api/item_option_values`
- `GET /api/item_option_values/{item_option_value}`
- `PUT|PATCH /api/item_option_values/{item_option_value}`
- `DELETE /api/item_option_values/{item_option_value}`

Create/update fields:

```json
{
  "item_option_id": 1,
  "option_value_id": 1,
  "price": 0.5,
  "in_stock": true,
  "qty": null,
  "option_dependency_id": null
}
```

### Option dependencies

- `GET /api/option_dependencies?parent_option_value_id=1&child_option_id=2`
- `POST /api/option_dependencies`
- `GET /api/option_dependencies/{option_dependency}`
- `PUT|PATCH /api/option_dependencies/{option_dependency}`
- `DELETE /api/option_dependencies/{option_dependency}`

Request:

```json
{
  "parent_option_value_id": 10,
  "child_option_id": 5
}
```

`parent_option_value_id` points to an `item_option_values` row. `child_option_id` points to an `item_options` row.

### Taxes

- `GET /api/taxes`
- `POST /api/taxes`
- `GET /api/taxes/{tax}`
- `PUT|PATCH /api/taxes/{tax}`
- `DELETE /api/taxes/{tax}`

Request:

```json
{
  "name": "VAT",
  "rate": 15,
  "type": "percentage"
}
```

### Branches

- `GET /api/branches`
- `POST /api/branches`
- `GET /api/branches/{branch}`
- `PUT|PATCH /api/branches/{branch}`
- `DELETE /api/branches/{branch}`
- `POST /api/branches/{branch}/items`

Branch request:

```json
{
  "name": "Main Branch",
  "address": "1 Main St",
  "phone": "+12645551234",
  "active": true
}
```

Sync branch items:

```json
{
  "item_ids": [1, 2, 3]
}
```

### Bundles

- `GET /api/bundles`
- `GET /api/guest/bundles`
- `GET /api/me/bundles`

Returns active/orderable bundles with bundle items and option value selections. Bundle management is mostly admin CMS, not full public CRUD in `routes/api.php`.

### Offers

- `GET /api/guest/offers`
- `GET /api/me/offers`

Returns currently active customer-facing offers. Offer management is mostly admin CMS.

## Staff Orders and POS Endpoints

### Customer search

- `GET /api/customers?search=<term>` searches customer `name`, `phone`, and `email` for a partial match.
- Requires a Sanctum Bearer token for a staff or admin user. Customer and driver tokens receive `403`.
- Returns a JSON array of matching customer records, including `id` for the POS order's `customer_id`. There is no pagination; omitting `search` returns all customers.

Example: `GET /api/customers?search=smith` with `Authorization: Bearer <token>`.

### Orders

- `GET /api/orders`
- `POST /api/orders`
- `GET /api/orders/{order}`
- `PUT|PATCH /api/orders/{order}`
- `DELETE /api/orders/{order}`
- `GET /api/orders/history`
- `POST /api/orders/{order}/rewards/redeem`
- `POST /api/orders/{order}/referral-rewards/redeem`

POS order creation attaches the authenticated user's open cash session when one exists and mutates session totals. Do not reuse this behavior for guest checkout.

Create request:

```json
{
  "customer_id": 1,
  "status_id": 1,
  "subtotal": 25,
  "tax": 0,
  "service_charge": 0,
  "total": 25,
  "items": [
    {
      "item_id": 1,
      "quantity": 1,
      "price": 12.5,
      "note": "No onions",
      "options": [
        {
          "option_value_id": 1,
          "price": 0.5,
          "qty": 1,
          "parent_option_value_id": null
        }
      ]
    }
  ]
}
```

Reward redemption:

```json
{
  "reward_program_id": 1,
  "item_id": 10
}
```

Referral reward redemption:

```json
{
  "referral_program_id": 1,
  "item_id": 10
}
```

For a newly referred customer's reward, use `welcome_reward_id` instead of `referral_program_id`:

```json
{
  "welcome_reward_id": 2,
  "item_id": 10,
  "quantity": 1
}
```

The welcome reward ID is returned in `referral_welcome_rewards` by `GET /api/me/rewards` and `GET /api/customers/{customer}/rewards`. Each entry includes its eligible `category` or exact `item`, granted `quantity`, `redeemed_quantity`, and `rewards_available`. A new customer receives this reward when registering with a valid referral code if the active referral program has a new customer reward configured in Admin → Rewards. Reversing the referral revokes any unredeemed welcome reward. Referrer rewards continue to use `referral_program_id`.

Authenticated customer web checkout (`POST /api/me/orders`) can redeem the welcome reward on an item line by setting `is_reward_item: true` and `welcome_reward_id` to the entry ID. The reward must belong to that customer and match the selected item or category; an invalid or already-spent reward rejects the whole order.

### Order items

- `GET /api/order-items`
- `POST /api/order-items`
- `GET /api/order-items/{order_item}`
- `PUT|PATCH /api/order-items/{order_item}`
- `DELETE /api/order-items/{order_item}`

Create/update fields:

```json
{
  "order_id": 1,
  "item_id": 1,
  "quantity": 1,
  "price": 12.5,
  "note": "No onions",
  "options": [
    {
      "option_value_id": 1,
      "price": 0.5,
      "qty": 1,
      "parent_option_value_id": null
    }
  ]
}
```

### Payments

- `GET /api/payments`
- `POST /api/payments`
- `GET /api/payments/{payment}`
- `PUT|PATCH /api/payments/{payment}`
- `DELETE /api/payments/{payment}`

Request:

```json
{
  "order_id": 1,
  "amount": 25,
  "method": "cash",
  "reference": "optional"
}
```

### Tips

- `GET /api/tips`
- `POST /api/tips`
- `GET /api/tips/{tip}`
- `PUT|PATCH /api/tips/{tip}`
- `DELETE /api/tips/{tip}`

Request:

```json
{
  "order_id": 1,
  "amount": 5
}
```

### Cash sessions

- `GET /api/sessions`
- `POST /api/sessions`
- `GET /api/sessions/current`
- `GET /api/sessions/{session}`
- `POST /api/sessions/{cashSession}/close`
- `PATCH /api/sessions/{cashSession}/totals`

Open request:

```json
{
  "opening_amount": 100
}
```

Close request:

```json
{
  "closing_amount": 500
}
```

Totals patch request:

```json
{
  "total_sales": 250,
  "total_service_charge": 25
}
```

### Withdrawals

- `GET /api/withdrawals`
- `POST /api/withdrawals`
- `GET /api/withdrawals/{withdrawal}`
- `DELETE /api/withdrawals/{withdrawal}`

Request:

```json
{
  "amount": 50,
  "reason": "Cash drop",
  "session_id": 1
}
```

## Settings, Statuses, Rewards, Notifications

### Settings

The following endpoints are staff-only and require `auth:sanctum` plus the `staff` middleware. Customer and guest applications must use `GET /api/guest/settings/{key}`, which exposes only explicitly allowlisted values.

- `GET /api/settings`
- `GET /api/settings/{key}`
- `PUT /api/settings/{key}`
- `POST /api/settings/bulk`

Single setting update:

```json
{
  "value": "new value"
}
```

Bulk update:

```json
{
  "settings": {
    "restaurant_name": "It's A Wrap",
    "service_charge": "10"
  }
}
```

### Statuses

- `GET /api/statuses` is available to staff and drivers.
- `POST /api/statuses`
- `GET /api/statuses/{status}`
- `PUT|PATCH /api/statuses/{status}`
- `DELETE /api/statuses/{status}`

Request:

```json
{
  "name": "pending",
  "color": "#7c9a8a",
  "sort_order": 1
}
```

### Rewards

- `GET /api/rewards/programs`
- `GET /api/customers/{customer}/rewards`
- `GET /api/me/rewards`
- `POST /api/orders/{order}/rewards/redeem`
- `POST /api/orders/{order}/referral-rewards/redeem`

Reward program records define earning category, reward category, thresholds, active dates, and quantities.

### Referral code

- `GET /api/me/referral-code`

Returns authenticated customer's referral code/link.

### Push subscriptions

- `POST /api/push-subscriptions`
- `DELETE /api/push-subscriptions/{pushSubscription}`

Request:

```json
{
  "token": "fcm-or-apns-token",
  "platform": "ios",
  "app_context": "customer",
  "device_name": "Alex's iPhone",
  "personal_access_token_id": null
}
```

## Delivery Endpoints

- `GET /api/guest/delivery-windows/today`
- `GET /api/me/delivery-windows/today`

Delivery window records can be recurring by weekday or specific date. Availability can be affected by capacity and time.

Delivery order payloads use a nested `delivery` object with selected `delivery_window_id`, address fields, and notes.

### Staff and driver mobile delivery API

Staff (`role_id = 2`) and drivers (`role_id = 4`) use the existing `POST /api/login`, `POST /api/logout`, `GET /api/user`, and `GET /api/statuses` endpoints. Admins also pass the existing staff-or-driver middleware. Customers cannot use these delivery routes. Staff and drivers can read statuses; only staff/admin users can manage them.

- `GET /api/delivery-windows/today` uses the same delivery window presenter as the guest and customer routes, with active windows and availability flags. This is the staff/driver token route; `/api/me/delivery-windows/today` remains customer-only.
- `GET /api/delivery-windows/{deliveryWindow}/orders` returns `{ "orders": [...] }` for orders attached through the `deliveries` table. Use optional `?date=YYYY-MM-DD` to filter a recurring window to one day. Staff/admin users see all attached orders. Drivers see only unassigned customer delivery orders that remain available and their own assigned customer deliveries. Orders include customer, status, delivery, items, and payments. `DeliveryWindow::orders()` is the Eloquent relationship behind this endpoint.

- `GET /api/driver/delivery-windows?date=YYYY-MM-DD` lists dated runs containing unassigned customer deliveries or the authenticated user's own deliveries. Each window includes `available_count` and `my_count`. The date defaults to today in the configured restaurant timezone.
- `GET /api/driver/deliveries?date=YYYY-MM-DD&scope=available` lists unassigned, pending delivery records for guest or signed-in customer orders. Use `scope=mine` for deliveries assigned to the authenticated staff or driver user. The date defaults to today. Responses include the delivery window, order, customer, items, order status, and payments.
- `GET /api/driver/deliveries/{delivery}` shows an available delivery or one assigned to the authenticated user.
- `POST /api/driver/delivery-windows/{deliveryWindow}/claim` with `{"delivery_date":"YYYY-MM-DD"}` atomically assigns all currently unassigned customer deliveries in that dated window to the authenticated staff or driver user. Past runs return `422`; an empty or already claimed run returns `409`.
- `PATCH /api/driver/deliveries/{delivery}/status` with `{"status_id":3}` updates the order status on a delivery assigned to the authenticated user. It uses the same reward and customer notification workflow as admin status updates. A completed or delivered order marks the delivery `delivered`; a cancelled order marks it `cancelled`.
- `POST /api/driver/deliveries/{delivery}/payments` with `{"amount":"13.00","method":"cash"}` records a completed payment on a delivery assigned to the authenticated user. Methods are `cash`, `card`, `mobile`, and `other`. Card payments require `card_last_four`. The amount must be positive, have at most two decimal places, and fit within the unpaid order balance.

These delivery routes return `403` for customer tokens and `404` when a delivery is assigned to someone else. Existing staff `/api/orders` and `/api/payments` write routes remain staff-only.

## Core Model Structures

This section describes practical API-facing structures, not every database column.

### `User`

Fields:

- `id`
- `firstname`
- `lastname`
- `username`
- `email`
- `password`
- `role_id`
- referral/customer linkage fields as present in migrations

Relationships:

- `role`
- `sessions`
- `withdrawals`
- `pushSubscriptions`
- `deliveryWindows`
- `assignedDeliveries`
- `customer`
- referral relationships

### `Role`

Fields:

- `id`
- `name`
- `description`

Relationship: `users`.

Admin access currently means `role_id === 1`; staff/customer middleware uses app-specific role checks.

### `Category`

Fields:

- `id`
- `name`
- `description`
- `icon`
- `color`
- `sort_order`
- `menu_visibility` boolean, defaults to `true`
- `media_id` legacy column may exist, but Plank Mediable `primary_image` is preferred.

Relationships:

- `items`
- reward/referral program category relationships
- media via Plank Mediable

API responses include `menu_visibility`, `primary_image_url`, and `primary_media`.

### `Item`

Fields:

- `id`
- `name`
- `description`
- `ingredients` legacy free-text database column; item read responses expose it as `ingredients_text`
- `allergens` legacy free-text database column
- `cost`
- `category_id`
- `media_id` legacy column may exist
- `stock_id`
- `active`
- `menu_visible`
- `image_path`
- `short_code`

Relationships:

- `category`
- `itemOptions`
- `ingredientRecords` / `ingredients()` via `item_ingredient`
- `taxes`
- `branches`
- `orderItems`
- media via Plank Mediable

Item read responses include structured `ingredients` with nested allergens, plus `ingredients_text`, `primary_image_url`, `primary_media`, category, taxes, and configured options depending on endpoint. The `ingredientRecords` relationship is not emitted as a separate JSON key. In Eloquent code, use `$item->ingredientRecords` for loaded records or `$item->ingredients()` for the relationship query; `$item->ingredients` is the legacy text attribute.

### `Ingredient`

Fields: `id`, `name`, `displayname`, nullable `description`, boolean `active`, and timestamps. `name` is unique. The model belongs to many `Item` records through `item_ingredient` and to many `Allergen` records through `ingredient_allergen`. API ingredient objects include an `allergens` array.

### `Allergen`

Fields: `id`, `name`, `displayname`, nullable `description`, boolean `active`, and timestamps. `name` is unique. The model belongs to many `Ingredient` records through `ingredient_allergen`. API allergen objects contain the five identity/display fields shown above, without a reverse ingredient list.

### `Option`

Fields:

- `id`
- `name`
- `title`
- `description`

Relationships:

- `optionValues`
- `itemOptions`
- media via Plank Mediable

API response includes `primary_image_url`, `primary_media`, and nested option values with their own media.

### `OptionValue`

Fields:

- `id`
- `option_id`
- `name`
- `price`

Relationships:

- `option`
- `optionDependencies`
- `itemOptionValues`
- `orderItemOptions`
- media via Plank Mediable

API response includes `primary_image_url` and `primary_media`.

### `ItemOption`

Fields:

- `id`
- `item_id`
- `option_id`
- `sort_order`
- `required`
- `type`
- `range`
- `max`
- `min`
- `qty`
- `enable_qty`

Relationships:

- `item`
- `option`
- `itemOptionValues`
- `childDependencies`

An `ItemOption` is the option group as configured for one item.

### `ItemOptionValue`

Fields:

- `id`
- `item_option_id`
- `option_value_id`
- `price`
- `in_stock`
- `qty`
- `option_dependency_id`

Relationships:

- `itemOption`
- `optionValue`
- `parentDependencies`
- `optionDependency`

This is the per-item availability/price row for an `OptionValue`.

### `OptionDependency`

Fields:

- `id`
- `parent_option_value_id`
- `child_option_id`

Relationships:

- `parentOptionValue` points to `ItemOptionValue`
- `childOption` points to `ItemOption`

### `Order`

Fields:

- `id`
- `number`
- `customer_id`
- `status_id`
- `session_id`
- `subtotal`
- `tax`
- `service_charge`
- `total`
- `source`
- `idempotency_key`
- soft delete timestamps

Relationships:

- `customer`
- `status`
- `session`
- `orderItems`
- `participants`
- `rewardLedgerEntries`
- `delivery`
- `payments`
- `tips`

Guest orders and POS orders follow different accounting rules.

### `OrderItem`

Fields:

- `id`
- `order_id`
- `item_id`
- `participant_id`
- `quantity`
- `price`
- `note`
- reward/referral redemption fields

Relationships:

- `order`
- `participant`
- `item`
- `orderItemOptions`
- reward/referral ledger references

Helpers:

- `lineTotal()`
- `undiscountedLineTotal()`

### `OrderItemOption`

Fields:

- `id`
- `order_item_id`
- `option_value_id`
- `parent_option_value_id`
- `price`
- `qty`

Relationships:

- `orderItem`
- `optionValue`
- `parentOptionValue`

### `OrderParticipant`

Fields:

- `id`
- `order_id`
- `client_id`
- `name`

Relationships:

- `order`
- `orderItems`

### `Customer`

Fields:

- `id`
- `name`
- `email`
- `phone`
- `source`
- `user_id`
- `gender`, `address`, `city`, `state`, `zip_code`, `country`, `dob`
- `latitude`, `longitude` (decimal degrees)

Relationships:

- `orders`
- `rewardAccounts`
- `rewardLedgerEntries`
- `user`

Attribute:

- `display_name`

### `CashSession`

Fields:

- `id`
- `user_id`
- `opening_amount`
- `closing_amount`
- `total_sales`
- `total_service_charge`
- opened/closed timestamps

Relationships:

- `user`
- `orders`
- `withdrawals`

### `Payment`

Fields:

- `id`
- `order_id`
- `amount`
- `method`
- `reference`

Relationship: `order`.

### `Tip`

Fields:

- `id`
- `order_id`
- `amount`

Relationship: `order`.

### `Withdrawal`

Fields:

- `id`
- `session_id`
- `user_id`
- `amount`
- `reason`

Relationships:

- `session`
- `user`

### `Status`

Fields:

- `id`
- `name`
- `color`
- `sort_order`

Relationship: `orders`.

### `Tax`

Fields:

- `id`
- `name`
- `rate`
- `type`

Relationship: `items`.

### `Branch`

Fields:

- `id`
- `name`
- `address`
- `phone`
- `active`

Relationships:

- `items`
- `deliveryWindows`

### `DeliveryWindow`

Fields:

- `id`
- `branch_id`
- `name`
- `date`
- `weekday`
- `start_time`
- `end_time`
- `capacity`
- `active`

Relationships:

- `branch`
- `drivers`
- `deliveries`
- `orders` (through the `deliveries` table)

### `Delivery`

Fields:

- `id`
- `order_id`
- `delivery_window_id`
- `assigned_driver_id`
- address snapshot fields
- status/timestamps

Relationships:

- `order`
- `deliveryWindow`
- `assignedDriver`

### `Bundle`

Fields:

- `id`
- `name`
- `description`
- active/date fields
- price/availability fields
- creator fields

Relationships:

- `bundleItems`
- `offers`
- `creator`
- media via Plank Mediable

### `BundleItem`

Fields:

- `id`
- `bundle_id`
- `item_id`
- `quantity`
- `sort_order`
- `price_override`
- `label_override`

Relationships:

- `bundle`
- `item`
- `optionValues`

### `BundleItemOptionValue`

Fields:

- `id`
- `bundle_item_id`
- `item_option_id`
- `option_value_id`
- `parent_option_value_id`
- `quantity`
- `price_override`

Relationships:

- `bundleItem`
- `itemOption`
- `optionValue`
- `parentOptionValue`

### `Offer`

Fields:

- `id`
- `name`
- `description`
- qualifying/reward category and item IDs
- bundle ID
- discount/reward configuration fields
- active/date fields
- creator fields

Relationships:

- `qualifyingCategory`
- `qualifyingItem`
- `rewardCategory`
- `rewardItem`
- `bundle`
- `creator`
- media via Plank Mediable

### Reward and Referral Models

Purchase reward models:

- `RewardProgram`
- `CustomerRewardAccount`
- `RewardLedgerEntry`

Referral models:

- `ReferralProgram`
- `UserReferralCode`
- `UserReferral`
- `UserReferralRewardAccount`
- `UserReferralLedgerEntry`

These models track earning thresholds, reward balances, ledger entries, reversals, and redemptions. Prefer service classes under `app/Services/Rewards` for mutations instead of writing ledger rows directly.

### `PushSubscription`

Fields:

- `id`
- `user_id`
- `personal_access_token_id`
- `token`
- `platform`
- `app_context`
- `device_name`
- `revoked_at`

Relationships:

- `user`
- `personalAccessToken`

Scopes:

- `active`
- `forPosOrderConfirmation`

### `Setting`

Fields:

- `id`
- `key`
- `value`
- metadata fields as defined by migration/model

## Agent Guidance

- Prefer `storage/api-docs/api-docs.json` for exact OpenAPI request/response schemas.
- Prefer controller validation rules for exact required/optional request fields.
- Preserve guest/POS separation. Guest orders must not mutate cash sessions.
- For media, prefer `media_id` plus Plank Mediable tag `primary_image`; do not rely on legacy `media_id` columns where Plank relations are implemented.
- For option customizers, distinguish:
  - `options`: reusable option groups.
  - `option_values`: reusable base values.
  - `item_options`: an option group attached to one item.
  - `item_option_values`: one item-specific value with item-specific price/stock/qty.
  - `option_dependencies`: dependency links between item-specific values/groups.
- Use transactions for multi-row order, bundle, reward, and option sync mutations.
- Keep Sanctum API auth separate from web/admin session auth.
