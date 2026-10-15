<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\ContactChannelResource;
use App\Models\ContactChannel;
use Illuminate\Http\JsonResponse;
use App\Traits\ApiResponse;

class ContactChannelController extends Controller
{
    use ApiResponse;

    /**
     * Display a listing of the resource.
     */
    public function index(): JsonResponse
    {
        $channels = ContactChannel::where('is_active', true)
            ->orderBy('sort_order', 'asc')
            ->get();

        return $this->successResponse(
            data: ContactChannelResource::collection($channels),
        );
    }
}
