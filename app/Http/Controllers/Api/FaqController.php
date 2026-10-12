<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\FilterFaqRequest;
use App\Http\Resources\FaqResource;
use App\Models\Faq;
use App\Traits\ApiResponse;
use Illuminate\Http\JsonResponse;

class FaqController extends Controller
{
    use ApiResponse;

    public function index(FilterFaqRequest $request): JsonResponse
    {
        $category = $request->validated('category');

        $faqs = Faq::query()
            ->where('is_active', true)
            ->when(
                $category !== null,
                fn($query) => $query->where('category', $category)
            )
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get();

        return $this->successResponse(
            data: FaqResource::collection($faqs),
            message: 'FAQs retrieved successfully.'
        );
    }
}
