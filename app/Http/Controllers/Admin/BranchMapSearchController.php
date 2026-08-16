<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\OpenStreetMapGeocoder;
use Filament\Facades\Filament;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class BranchMapSearchController extends Controller
{
    public function search(Request $request, OpenStreetMapGeocoder $geocoder): JsonResponse
    {
        $this->authorizeAdmin($request);

        $data = $request->validate([
            'q' => ['required', 'string', 'min:3', 'max:200'],
            'latitude' => ['nullable', 'numeric', 'between:-90,90'],
            'longitude' => ['nullable', 'numeric', 'between:-180,180'],
        ]);

        return response()->json(['data' => $geocoder->search(
            $data['q'],
            isset($data['latitude']) ? (float) $data['latitude'] : null,
            isset($data['longitude']) ? (float) $data['longitude'] : null,
        )]);
    }

    public function reverse(Request $request, OpenStreetMapGeocoder $geocoder): JsonResponse
    {
        $this->authorizeAdmin($request);

        $data = $request->validate([
            'latitude' => ['required', 'numeric', 'between:-90,90'],
            'longitude' => ['required', 'numeric', 'between:-180,180'],
        ]);

        return response()->json(['data' => $geocoder->reverse(
            (float) $data['latitude'],
            (float) $data['longitude'],
        )]);
    }

    private function authorizeAdmin(Request $request): void
    {
        abort_unless($request->user()?->canAccessPanel(Filament::getPanel('admin')), 403);
    }
}
