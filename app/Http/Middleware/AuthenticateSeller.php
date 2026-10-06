<?php

namespace App\Http\Middleware;

use App\Traits\ApiResponse;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class AuthenticateSeller
{
    use ApiResponse;

    public function handle(Request $request, Closure $next): Response
    {
        $user = Auth::guard('seller')->user();

        if ($user === null) {
            return $this->errorResponse('Unauthenticated.', statusCode: Response::HTTP_UNAUTHORIZED);
        }

        if ($user->seller?->status !== 'active') {
            return $this->errorResponse('Your seller account is not active.', statusCode: Response::HTTP_FORBIDDEN);
        }

        $request->setUserResolver(fn () => $user);

        return $next($request);
    }
}
