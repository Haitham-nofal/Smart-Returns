<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\FilterFaqRequest;
use App\Http\Resources\FaqResource;
use App\Models\Faq;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class FaqController extends Controller
{
    public function index(FilterFaqRequest $request): AnonymousResourceCollection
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

        return FaqResource::collection($faqs);
    }
}
