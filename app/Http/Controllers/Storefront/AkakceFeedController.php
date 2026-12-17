<?php

declare(strict_types=1);

namespace App\Http\Controllers\Storefront;

use App\Http\Controllers\Controller;
use App\Services\Marketplace\AkakceFeed;
use App\Support\Dealer\DealerAccess;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class AkakceFeedController extends Controller
{
    public function __invoke(Request $request, AkakceFeed $feed): Response
    {
        // Bayi modunda fiyatlar herkese acik yayinlanmaz.
        if (DealerAccess::enabled() || ! $feed->tokenIsValid($request->query('token'))) {
            abort(404);
        }

        return response($feed->xml(), 200, [
            'Content-Type' => 'application/xml; charset=UTF-8',
            'X-Robots-Tag' => 'noindex, nofollow',
        ]);
    }
}
