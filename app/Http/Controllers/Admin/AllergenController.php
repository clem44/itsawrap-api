<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Allergen;
use App\Models\Ingredient;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class AllergenController extends Controller
{
    public function index(): View
    {
        $records = Allergen::query()->with('ingredients')->orderBy('name')->paginate(15);
        $choices = Ingredient::query()->orderBy('name')->get(['id', 'name', 'displayname']);

        return view('admin.allergens.index', compact('records', 'choices'));
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $this->validateInput($request);

        DB::transaction(function () use ($validated) {
            $allergen = Allergen::query()->create(collect($validated)->except('ingredient_ids')->all());
            $allergen->ingredients()->sync($validated['ingredient_ids'] ?? []);
        });

        return to_route('admin.allergens.index')->with('success', 'Allergen created successfully.');
    }

    public function update(Request $request, Allergen $allergen): RedirectResponse
    {
        $validated = $this->validateInput($request, $allergen);

        DB::transaction(function () use ($allergen, $validated) {
            $allergen->update(collect($validated)->except('ingredient_ids')->all());
            $allergen->ingredients()->sync($validated['ingredient_ids'] ?? []);
        });

        return to_route('admin.allergens.index')->with('success', 'Allergen updated successfully.');
    }

    public function destroy(Allergen $allergen): RedirectResponse
    {
        if ($allergen->ingredients()->exists()) {
            return to_route('admin.allergens.index')->with('error', 'Cannot delete an allergen assigned to ingredients.');
        }

        $allergen->delete();

        return to_route('admin.allergens.index')->with('success', 'Allergen deleted successfully.');
    }

    private function validateInput(Request $request, ?Allergen $allergen = null): array
    {
        return $request->validate([
            'name' => ['required', 'string', 'max:255', Rule::unique('allergens')->ignore($allergen?->id)],
            'displayname' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'active' => ['required', 'boolean'],
            'ingredient_ids' => ['sometimes', 'array'],
            'ingredient_ids.*' => ['integer', 'distinct', 'exists:ingredients,id'],
        ]);
    }
}
