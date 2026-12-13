<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Slide;
use App\Models\Slider;
use App\Support\Sliders\SliderPresenter;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use OpenApi\Attributes as OA;

class GuestSliderController extends Controller
{
    #[OA\Get(
        path: '/guest/sliders/{slug}',
        summary: 'Get a published slider',
        description: 'Returns active slides visible to all clients or the requested client in display order. Omit client for browser slides; mobile apps should send client=mobile.',
        tags: ['Guest Sliders'],
        parameters: [
            new OA\Parameter(name: 'slug', in: 'path', required: true, schema: new OA\Schema(type: 'string'), example: 'homepage-main'),
            new OA\Parameter(name: 'client', in: 'query', required: false, description: 'Client requesting the slides. Defaults to browser.', schema: new OA\Schema(type: 'string', enum: ['mobile', 'browser'], default: 'browser')),
        ],
        responses: [
            new OA\Response(response: 200, description: 'Published slider', content: new OA\JsonContent(ref: '#/components/schemas/Slider')),
            new OA\Response(response: 404, description: 'Slider not found'),
            new OA\Response(response: 422, description: 'Invalid client'),
        ]
    )]
    public function show(Request $request, string $slug, SliderPresenter $presenter): JsonResponse
    {
        $validated = $request->validate([
            'client' => ['sometimes', 'required', Rule::in([Slide::VISIBLE_TO_BROWSER, Slide::VISIBLE_TO_MOBILE])],
        ]);
        $client = $validated['client'] ?? Slide::VISIBLE_TO_BROWSER;

        $slider = Slider::query()
            ->active()
            ->where('slug', $slug)
            ->with([
                'slides' => fn ($query) => $query->active()->visibleTo($client)->with('buttons')->withMedia(Slide::IMAGE_TAG),
            ])
            ->firstOrFail();

        return response()->json($presenter->present($slider, publishedOnly: true));
    }
}
