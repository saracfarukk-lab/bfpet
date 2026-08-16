<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Support\Admin\GlobalSearch;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AdminSearchController extends Controller
{
    public function __construct(private readonly GlobalSearch $search) {}

    public function __invoke(Request $request): JsonResponse
    {
        $term = (string) $request->string('q');

        return response()->json([
            'q' => $term,
            'groups' => $this->search->search($request->user(), $term),
        ]);
    }
}
