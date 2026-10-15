<?php

namespace App\Http\Controllers\Api;

use App\Enums\Category;
use App\Http\Controllers\Controller;
use App\Http\Requests\StoreContactMessageRequest;
use App\Models\ContactMessage;
use Illuminate\Http\JsonResponse;

class ContactMessageController extends Controller
{
    public function store(StoreContactMessageRequest $request)
    : JsonResponse
    {
        // Validate the request data
        $validatedData = $request->validated();

        $contactMessage = ContactMessage::create([
            'seller_user_id' => $request->user()->id,
            'category' => $request->validated('category'),
            'subject' => $request->validated('subject'),
            'message' => $request->validated('message'),
        ]);

        return $this->successResponse(
            message: 'Contact message submitted successfully.'
        );
    }

    public function getCategories(): JsonResponse
    {
        return $this->successResponse(
            data: Category::cases(),
        );
    }
}
