<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Ingredient;
use App\Support\Ingredients\IngredientPresenter;
use Illuminate\Http\JsonResponse;
use OpenApi\Attributes as OA;

class IngredientController extends Controller
{
    #[OA\Get(path: '/guest/ingredients', summary: 'List active ingredients', tags: ['Guest', 'Ingredients'], responses: [
        new OA\Response(response: 200, description: 'Active ingredients', content: new OA\JsonContent(type: 'array', items: new OA\Items(ref: '#/components/schemas/Ingredient'))),
        new OA\Response(response: 429, description: 'Too many requests'),
    ])]
    public function guestIndex(IngredientPresenter $presenter): JsonResponse
    {
        return response()->json(Ingredient::query()
            ->where('active', true)
            ->with(['allergens' => fn ($query) => $query->where('active', true)])
            ->orderBy('name')
            ->get()
            ->map($presenter->ingredient(...)));
    }

    #[OA\Get(path: '/ingredients', summary: 'List ingredients', tags: ['Ingredients'], security: [['bearerAuth' => []]], responses: [
        new OA\Response(response: 200, description: 'Ingredients', content: new OA\JsonContent(type: 'array', items: new OA\Items(ref: '#/components/schemas/Ingredient'))),
        new OA\Response(response: 401, description: 'Unauthenticated'),
    ])]
    public function index(IngredientPresenter $presenter): JsonResponse
    {
        return response()->json(Ingredient::query()
            ->with('allergens')
            ->orderBy('name')
            ->get()
            ->map($presenter->ingredient(...)));
    }

    #[OA\Get(path: '/guest/ingredients/{ingredient}', summary: 'Get an active ingredient', tags: ['Guest', 'Ingredients'], parameters: [
        new OA\Parameter(name: 'ingredient', in: 'path', required: true, schema: new OA\Schema(type: 'integer')),
    ], responses: [
        new OA\Response(response: 200, description: 'Ingredient', content: new OA\JsonContent(ref: '#/components/schemas/Ingredient')),
        new OA\Response(response: 404, description: 'Ingredient not found or inactive'),
        new OA\Response(response: 429, description: 'Too many requests'),
    ])]
    public function guestShow(Ingredient $ingredient, IngredientPresenter $presenter): JsonResponse
    {
        abort_unless($ingredient->active, 404);

        $ingredient->load(['allergens' => fn ($query) => $query->where('active', true)]);

        return response()->json($presenter->ingredient($ingredient));
    }

    #[OA\Get(path: '/ingredients/{ingredient}', summary: 'Get an ingredient', tags: ['Ingredients'], security: [['bearerAuth' => []]], parameters: [
        new OA\Parameter(name: 'ingredient', in: 'path', required: true, schema: new OA\Schema(type: 'integer')),
    ], responses: [
        new OA\Response(response: 200, description: 'Ingredient', content: new OA\JsonContent(ref: '#/components/schemas/Ingredient')),
        new OA\Response(response: 401, description: 'Unauthenticated'),
        new OA\Response(response: 404, description: 'Ingredient not found'),
    ])]
    public function show(Ingredient $ingredient, IngredientPresenter $presenter): JsonResponse
    {
        return response()->json($presenter->ingredient($ingredient->load('allergens')));
    }
}
