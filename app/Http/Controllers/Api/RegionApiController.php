<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Cme;
use App\Models\City;
use App\Models\Sector;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;

class RegionApiController extends Controller
{
    /**
     * GET /regions
     *
     * Returns the active CMES -> City -> Sector hierarchy used to populate
     * the mobile app's location pickers (replaces the old hard-coded mock).
     *
     * Shape:
     * {
     *   "success": true,
     *   "data": [
     *     {
     *       "id": 1, "name": "Karachi South", "code": "CMS-KHI-S",
     *       "cities": [
     *         { "id": 3, "name": "GWD", "sectors": [ {"id": 9, "name": "..."} ] }
     *       ]
     *     }
     *   ]
     * }
     */
    public function index(Request $request)
    {
        $regions = Cache::remember('api.regions.tree', now()->addMinutes(10), function () {
            return Cme::where('status', 1)
                ->orderBy('name')
                ->with([
                    'cities' => fn ($q) => $q->where('status', 1)->orderBy('name')
                        ->with(['sectors' => fn ($s) => $s->where('status', 1)->orderBy('name')]),
                ])
                ->get()
                ->map(fn (Cme $cme) => [
                    'id' => $cme->id,
                    'name' => $cme->name,
                    'code' => $cme->code ?? $this->makeCode($cme->name),
                    'cities' => $cme->cities->map(fn (City $city) => [
                        'id' => $city->id,
                        'name' => $city->name,
                        'sectors' => $city->sectors->map(fn (Sector $sector) => [
                            'id' => $sector->id,
                            'name' => $sector->name,
                        ])->values(),
                    ])->values(),
                ])
                ->values();
        });

        return response()->json([
            'success' => true,
            'data' => $regions,
        ]);
    }

    /**
     * GET /regions/cities
     * Flat list of active cities (optionally filtered by ?cme_id=).
     */
    public function cities(Request $request)
    {
        $query = City::where('status', 1);

        if ($request->filled('cme_id')) {
            $query->where('cme_id', (int) $request->input('cme_id'));
        }

        $cities = $query->orderBy('name')->get(['id', 'cme_id', 'name']);

        return response()->json([
            'success' => true,
            'data' => $cities,
        ]);
    }

    /**
     * GET /regions/cities/{city}/sectors
     * Flat list of active sectors for a city.
     */
    public function sectors(Request $request, $city)
    {
        $sectors = Sector::where('status', 1)
            ->where('city_id', (int) $city)
            ->orderBy('name')
            ->get(['id', 'city_id', 'name']);

        return response()->json([
            'success' => true,
            'data' => $sectors,
        ]);
    }

    private function makeCode($name): string
    {
        $slug = preg_replace('/[^A-Za-z0-9]+/', '-', (string) $name);

        return 'CMS-' . strtoupper(trim($slug, '-'));
    }
}
