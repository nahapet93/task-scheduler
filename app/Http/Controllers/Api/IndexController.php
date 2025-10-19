<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;

final class IndexController extends Controller
{
    public function index(): JsonResponse
    {
        return response()->json([
            'data' => 'test',
        ]);
    }
}
