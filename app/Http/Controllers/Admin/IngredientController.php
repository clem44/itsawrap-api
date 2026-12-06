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

class IngredientController extends Controller
{
    public function index(): View
    {
        $records = Ingredient::query()->with('allergens')->withCount('items')->orderBy('name')->paginate(15);
        $choices = Allergen::query()->orderBy('name')->get(['id', 'name', 'displayname']);

        return view('admin.ingredients.index', compact('records', 'choices'));
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $this->validateInput($request);

        DB::transaction(function () use ($validated) {
            $ingredient = Ingredient::query()->create(collect($validated)->except('allergen_ids')->all());
            $ingredient->allergens()->sync($validated['allergen_ids'] ?? []);
        });

        return to_route('admin.ingredients.index')->with('success', 'Ingredient created successfully.');
    }

    public function update(Request $request, Ingredient $ingredient): RedirectResponse
    {
        $validated = $this->validateInput($request, $ingredient);

        DB::transaction(function () use ($ingredient, $validated) {
            $ingredient->update(collect($validated)->except('allergen_ids')->all());
            $ingredient->allergens()->sync($validated['allergen_ids'] ?? []);
        });

        return to_route('admin.ingredients.index')->with('success', 'Ingredient updated successfully.');
    }

    public function destroy(Ingredient $ingredient): RedirectResponse
    {
        if ($ingredient->items()->exists()) {
            return to_route('admin.ingredients.index')->with('error', 'Cannot delete an ingredient assigned to items.');
        }

        $ingredient->delete();

        return to_route('admin.ingredients.index')->with('success', 'Ingredient deleted successfully.');
    }

    private function validateInput(Request $request, ?Ingredient $ingredient = null): array
    {
        return $request->validate([
            'name' => ['required', 'string', 'max:255', Rule::unique('ingredients')->ignore($ingredient?->id)],
            'displayname' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'active' => ['required', 'boolean'],
            'allergen_ids' => ['sometimes', 'array'],
            'allergen_ids.*' => ['integer', 'distinct', 'exists:allergens,id'],
        ]);
    }
}
