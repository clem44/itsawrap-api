<?php

namespace App\Http\Requests\Api\Customer;

use App\Http\Requests\Api\Concerns\ValidatesOrderParticipants;
use App\Models\Bundle;
use App\Models\Item;
use App\Models\OptionValue;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class StoreCustomerOrderRequest extends FormRequest
{
    use ValidatesOrderParticipants;

    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, array<int, string>|string>
     */
    public function rules(): array
    {
        return [
            'number' => ['nullable', 'string', 'max:50'],
            'branch_id' => ['required', 'integer', 'exists:branches,id'],
            'subtotal' => ['required', 'numeric', 'min:0', 'max:99999.99'],
            'service_charge' => ['nullable', 'numeric', 'min:0', 'max:99999.99'],
            'total' => ['required', 'numeric', 'min:0', 'max:99999.99'],
            'comments' => ['nullable', 'string', 'max:1000'],
            'is_delivery' => ['required', 'boolean'],
            'delivery_window_id' => ['nullable', 'integer', 'exists:delivery_windows,id'],
            'delivery_address' => ['nullable', 'string', 'max:1000'],
            'delivery_latitude' => ['nullable', 'numeric', 'between:-90,90'],
            'delivery_longitude' => ['nullable', 'numeric', 'between:-180,180'],
            'delivery_instructions' => ['nullable', 'string', 'max:1000'],
            'idempotency_key' => ['nullable', 'string', 'max:100'],
            ...$this->participantRules(),
            'items' => ['nullable', 'array', 'max:25'],
            'items.*.item_id' => ['required', 'integer', 'exists:items,id'],
            'items.*.price' => ['required', 'numeric', 'min:0', 'max:9999.99'],
            'items.*.quantity' => ['required', 'integer', 'min:1', 'max:20'],
            ...$this->itemParticipantRules(),
            'items.*.comment' => ['nullable', 'string', 'max:255'],
            // Marks the line the customer is spending a reward on; the balance
            // itself is checked server-side when the order is created.
            'items.*.is_reward_item' => ['nullable', 'boolean'],
            'items.*.reward_program_id' => ['nullable', 'integer', 'exists:reward_programs,id'],
            'items.*.welcome_reward_id' => ['nullable', 'integer', 'exists:referral_welcome_rewards,id'],
            'items.*.options' => ['nullable', 'array', 'max:30'],
            'items.*.options.*.option_value_id' => ['required', 'integer', 'exists:option_values,id'],
            'items.*.options.*.price' => ['nullable', 'numeric', 'min:0', 'max:9999.99'],
            'items.*.options.*.qty' => ['nullable', 'integer', 'min:1', 'max:20'],
            'items.*.options.*.parent_option_value_id' => ['nullable', 'integer', 'exists:option_values,id'],
            'bundles' => ['nullable', 'array', 'max:10'],
            'bundles.*.bundle_id' => ['required', 'integer', 'exists:bundles,id'],
            'bundles.*.quantity' => ['required', 'integer', 'min:1', 'max:20'],
            ...$this->bundleParticipantRules(),
            'bundles.*.comment' => ['nullable', 'string', 'max:255'],
            'meal_deals' => ['nullable', 'array', 'max:10'],
            'meal_deals.*.meal_deal_id' => ['required', 'integer', 'exists:meal_deals,id'],
            'meal_deals.*.item_id' => ['nullable', 'integer', 'exists:items,id'],
            'meal_deals.*.quantity' => ['required', 'integer', 'min:1', 'max:20'],
            'meal_deals.*.selections' => ['required', 'array'],
            'meal_deals.*.selections.*' => ['array', 'max:20'],
            'meal_deals.*.selections.*.*' => ['required', 'integer', 'min:1'],
            ...$this->mealDealParticipantRules(),
        ];
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'service_charge' => $this->input('service_charge', 0),
            'idempotency_key' => $this->header('Idempotency-Key') ?? $this->input('idempotency_key'),
        ]);
    }

    /**
     * @return array<int, callable(\Illuminate\Validation\Validator): void>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                if (empty($this->input('items')) && empty($this->input('bundles')) && empty($this->input('meal_deals'))) {
                    $validator->errors()->add('items', 'Add at least one item, bundle, or Meal Deal.');
                }
                if (strlen((string) $this->getContent()) > 65535) {
                    $validator->errors()->add('payload', 'The order payload is too large.');
                }

                if ($this->boolean('is_delivery')) {
                    foreach (['delivery_window_id', 'delivery_address', 'delivery_latitude', 'delivery_longitude'] as $field) {
                        if (! $this->filled($field)) {
                            $validator->errors()->add($field, 'This field is required for delivery orders.');
                        }
                    }
                }

                $totalQuantity = 0;
                $totalOptions = 0;
                $this->validateParticipantAssignments($validator);

                foreach ($this->input('items', []) as $index => $item) {
                    $itemModel = Item::query()->find($item['item_id'] ?? null);
                    if ($itemModel === null || ! $itemModel->active || ! $itemModel->menu_visible) {
                        $validator->errors()->add("items.$index.item_id", 'The selected item is not available for ordering.');
                    }

                    $totalQuantity += (int) ($item['quantity'] ?? 0);
                    $totalOptions += count($item['options'] ?? []);

                    foreach ($item['options'] ?? [] as $optionIndex => $option) {
                        if (OptionValue::query()->whereKey($option['option_value_id'] ?? null)->whereHas('option', fn ($query) => $query->where('name', 'Protein 2'))->exists()) {
                            $validator->errors()->add("items.$index.options.$optionIndex.option_value_id", 'Protein 2 is only available in the Big Boy Meal Deal.');
                        }
                        if (isset($option['parent_option_value_id']) && $option['parent_option_value_id'] !== null) {
                            $parentOptionValue = OptionValue::query()->find($option['parent_option_value_id']);
                            if ($parentOptionValue === null) {
                                $validator->errors()->add("items.$index.options.$optionIndex.parent_option_value_id", 'The selected parent option is invalid.');
                            }
                        }
                    }
                }

                foreach ($this->input('bundles', []) as $index => $bundle) {
                    $bundleModel = Bundle::query()
                        ->availableForOrdering()
                        ->with('bundleItems.optionValues')
                        ->find($bundle['bundle_id'] ?? null);

                    if ($bundleModel === null) {
                        $validator->errors()->add("bundles.$index.bundle_id", 'The selected bundle is not available for ordering.');

                        continue;
                    }

                    foreach ($bundleModel->bundleItems as $bundleItem) {
                        $totalQuantity += $bundleItem->quantity * (int) ($bundle['quantity'] ?? 0);
                        $totalOptions += $bundleItem->optionValues->count();
                    }
                }

                if ($totalQuantity > 100) {
                    $validator->errors()->add('items', 'Orders may not contain more than 100 total item quantities.');
                }

                if ($totalOptions > 200) {
                    $validator->errors()->add('items', 'Orders may not contain more than 200 option selections.');
                }
            },
        ];
    }
}
