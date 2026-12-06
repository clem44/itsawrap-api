<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Allergen;
use App\Support\Ingredients\IngredientPresenter;
use Illuminate\Http\JsonResponse;
use OpenApi\Attributes as OA;

class AllergenController extends Controller
{
    #[OA\Get(path: '/guest/allergens', summary: 'List active allergens', tags: ['Guest', 'Allergens'], responses: [
        new OA\Response(response: 200, description: 'Active allergens', content: new OA\JsonContent(type: 'array', items: new OA\Items(ref: '#/components/schemas/Allergen'))),
        new OA\Response(response: 429, description: 'Too many requests'),
    ])]
    public function guestIndex(IngredientPresenter $presenter): JsonResponse
    {
        return response()->json(Allergen::query()->where('active', true)->orderBy('name')->get()->map($presenter->allergen(...)));
    }

    #[OA\Get(path: '/allergens', summary: 'List allergens', tags: ['Allergens'], security: [['bearerAuth' => []]], responses: [
        new OA\Response(response: 200, description: 'Allergens', content: new OA\JsonContent(type: 'array', items: new OA\Items(ref: '#/components/schemas/Allergen'))),
        new OA\Response(response: 401, description: 'Unauthenticated'),
    ])]
    public function index(IngredientPresenter $presenter): JsonResponse
    {
        return response()->json(Allergen::query()->orderBy('name')->get()->map($presenter->allergen(...)));
    }

    #[OA\Get(path: '/guest/allergens/{allergen}', summary: 'Get an active allergen', tags: ['Guest', 'Allergens'], parameters: [
        new OA\Parameter(name: 'allergen', in: 'path', required: true, schema: new OA\Schema(type: 'integer')),
    ], responses: [
        new OA\Response(response: 200, description: 'Allergen', content: new OA\JsonContent(ref: '#/components/schemas/Allergen')),
        new OA\Response(response: 404, description: 'Allergen not found or inactive'),
        new OA\Response(response: 429, description: 'Too many requests'),
    ])]
    public function guestShow(Allergen $allergen, IngredientPresenter $presenter): JsonResponse
    {
        abort_unless($allergen->active, 404);

        return response()->json($presenter->allergen($allergen));
    }

    #[OA\Get(path: '/allergens/{allergen}', summary: 'Get an allergen', tags: ['Allergens'], security: [['bearerAuth' => []]], parameters: [
        new OA\Parameter(name: 'allergen', in: 'path', required: true, schema: new OA\Schema(type: 'integer')),
    ], responses: [
        new OA\Response(response: 200, description: 'Allergen', content: new OA\JsonContent(ref: '#/components/schemas/Allergen')),
        new OA\Response(response: 401, description: 'Unauthenticated'),
        new OA\Response(response: 404, description: 'Allergen not found'),
    ])]
    public function show(Allergen $allergen, IngredientPresenter $presenter): JsonResponse
    {
        return response()->json($presenter->allergen($allergen));
    }
}
