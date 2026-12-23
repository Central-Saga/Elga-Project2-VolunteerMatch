<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Campus;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Cache;

class CampusController extends Controller
{
    public function index(): JsonResponse
    {
        $campuses = Cache::remember('campuses.active', 300, function () {
            return Campus::query()
                ->where('status', 'active')
                ->orderBy('name')
                ->get(['id', 'name', 'code']);
        });

        return response()->json([
            'message' => 'Campuses retrieved successfully.',
            'data' => $campuses,
        ]);
    }
}
