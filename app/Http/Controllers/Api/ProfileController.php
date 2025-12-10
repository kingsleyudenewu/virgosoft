<?php

namespace App\Http\Controllers\Api;

use App\Actions\Order\GetProfileAction;
use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ProfileController extends Controller
{
    public function __construct(
        private readonly GetProfileAction $getProfileAction,
    ) {}

    public function __invoke(Request $request): JsonResponse
    {
        $profile = $this->getProfileAction->execute($request->user());

        return response()->json([
            'success' => true,
            'data' => $profile->toArray(),
        ]);
    }
}
