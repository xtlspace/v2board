<?php

namespace App\Http\Controllers\V1\Guest;

use App\Http\Controllers\Controller;
use App\Services\NodeLocationService;

class ServerController extends Controller
{
    public function locations()
    {
        $service = new NodeLocationService();
        return response([
            'data' => $service->getLocations()
        ]);
    }
}
