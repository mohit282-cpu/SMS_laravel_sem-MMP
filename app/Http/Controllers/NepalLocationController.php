<?php

namespace App\Http\Controllers;

use App\Models\NepalDistrict;
use App\Models\NepalLocalLevel;
use App\Models\NepalProvince;
use App\Models\NepalWard;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;

class NepalLocationController extends Controller
{
    /**
     * Paginate a collection with bounded default/max limits while keeping
     * backward-compatible {data: [...], meta: {...}} JSON structure.
     */
    protected function paginateCollection(Request $request, $items, int $defaultPerPage = 50, int $maxPerPage = 200): JsonResponse
    {
        $collection = $items instanceof \Illuminate\Support\Collection ? $items : collect($items);
        $total = $collection->count();
        $perPage = (int) $request->query('per_page', $defaultPerPage);
        $perPage = max(1, min($maxPerPage, $perPage));
        $page = max(1, (int) $request->query('page', 1));
        $lastPage = max(1, (int) ceil($total / $perPage));
        $sliced = $collection->forPage($page, $perPage)->values();

        return response()->json([
            'data' => $sliced,
            'meta' => [
                'current_page' => $page,
                'per_page' => $perPage,
                'total' => $total,
                'last_page' => $lastPage,
                'has_more' => $page < $lastPage,
            ],
        ]);
    }

    public function provinces(Request $request): JsonResponse
    {
        $q = trim((string) $request->query('q', ''));
        $ttl = (int) config('cache.ttls.locations', 3600);

        if ($q === '') {
            $items = Cache::remember('nepal_loc_provinces', $ttl, function () {
                return NepalProvince::where('is_active', true)
                    ->orderBy('id')
                    ->get(['id', 'name', 'name_ne', 'code']);
            });
            return $this->paginateCollection($request, $items);
        }

        $items = NepalProvince::where('is_active', true)
            ->where(function ($sub) use ($q) {
                $sub->where('name', 'like', "%{$q}%")
                    ->orWhere('name_ne', 'like', "%{$q}%");
            })
            ->orderBy('id')
            ->get(['id', 'name', 'name_ne', 'code']);

        return $this->paginateCollection($request, $items);
    }

    public function districts(Request $request): JsonResponse
    {
        $provinceId = $request->query('province_id');
        $q = trim((string) $request->query('q', ''));
        $ttl = (int) config('cache.ttls.locations', 3600);

        if ($q === '' && $provinceId) {
            $cacheKey = 'nepal_loc_districts_p_' . (int) $provinceId;
            $items = Cache::remember($cacheKey, $ttl, function () use ($provinceId) {
                return NepalDistrict::where('is_active', true)
                    ->where('province_id', (int) $provinceId)
                    ->orderBy('name')
                    ->get(['id', 'province_id', 'name', 'name_ne', 'code']);
            });
            return $this->paginateCollection($request, $items);
        }

        $items = NepalDistrict::where('is_active', true)
            ->when($provinceId, function ($query) use ($provinceId) {
                $query->where('province_id', (int) $provinceId);
            })
            ->when($q !== '', function ($query) use ($q) {
                $query->where(function ($sub) use ($q) {
                    $sub->where('name', 'like', "%{$q}%")
                        ->orWhere('name_ne', 'like', "%{$q}%");
                });
            })
            ->orderBy('name')
            ->get(['id', 'province_id', 'name', 'name_ne', 'code']);

        return $this->paginateCollection($request, $items);
    }

    public function localLevels(Request $request): JsonResponse
    {
        $districtId = $request->query('district_id');
        $q = trim((string) $request->query('q', ''));
        $ttl = (int) config('cache.ttls.locations', 3600);

        if ($q === '' && $districtId) {
            $cacheKey = 'nepal_loc_locals_d_' . (int) $districtId;
            $items = Cache::remember($cacheKey, $ttl, function () use ($districtId) {
                return NepalLocalLevel::where('is_active', true)
                    ->where('district_id', (int) $districtId)
                    ->orderBy('name')
                    ->get(['id', 'district_id', 'name', 'name_ne', 'level_type', 'total_wards', 'code']);
            });
            return $this->paginateCollection($request, $items);
        }

        $items = NepalLocalLevel::where('is_active', true)
            ->when($districtId, function ($query) use ($districtId) {
                $query->where('district_id', (int) $districtId);
            })
            ->when($q !== '', function ($query) use ($q) {
                $query->where(function ($sub) use ($q) {
                    $sub->where('name', 'like', "%{$q}%")
                        ->orWhere('name_ne', 'like', "%{$q}%");
                });
            })
            ->orderBy('name')
            ->get(['id', 'district_id', 'name', 'name_ne', 'level_type', 'total_wards', 'code']);

        return $this->paginateCollection($request, $items);
    }

    public function wards(Request $request): JsonResponse
    {
        $localLevelId = (int) $request->query('local_level_id', 0);
        if ($localLevelId < 1) {
            return response()->json(['data' => [], 'message' => __('Invalid local government ID.')], 422);
        }

        $localLevel = NepalLocalLevel::where('is_active', true)->find($localLevelId);
        if (!$localLevel) {
            return response()->json(['data' => [], 'message' => __('Local government not found or inactive.')], 404);
        }

        $wards = NepalWard::where('local_level_id', $localLevel->id)
            ->where('is_active', true)
            ->orderBy('ward_number')
            ->get(['id', 'ward_number', 'name', 'name_ne']);

        if ($wards->isNotEmpty()) {
            return response()->json(['data' => $wards]);
        }

        if ($localLevel->total_wards >= 1 && $localLevel->total_wards <= 35) {
            $generated = [];
            for ($i = 1; $i <= $localLevel->total_wards; $i++) {
                $generated[] = [
                    'ward_number' => $i,
                    'name' => 'Ward ' . $i,
                    'name_ne' => 'वडा नं. ' . \App\Helpers\NepaliHelper::toDevanagari((string) $i),
                ];
            }
            return response()->json(['data' => $generated]);
        }

        return response()->json(['data' => [], 'message' => __('Ward data is unavailable for this local government.')]);
    }

    public function apiProvinceDistricts(Request $request, int $province): JsonResponse
    {
        $prov = NepalProvince::where('is_active', true)->find($province);
        if (!$prov) {
            return response()->json(['message' => __('Province not found.')], 404);
        }

        $ttl = (int) config('cache.ttls.locations', 3600);
        $items = Cache::remember('nepal_loc_districts_p_' . $prov->id, $ttl, function () use ($prov) {
            return NepalDistrict::where('is_active', true)
                ->where('province_id', $prov->id)
                ->orderBy('name')
                ->get(['id', 'province_id', 'name', 'name_ne', 'code']);
        });

        return $this->paginateCollection($request, $items);
    }

    public function apiDistrictLocalGovernments(Request $request, int $district): JsonResponse
    {
        $dist = NepalDistrict::where('is_active', true)->find($district);
        if (!$dist) {
            return response()->json(['message' => __('District not found.')], 404);
        }

        $ttl = (int) config('cache.ttls.locations', 3600);
        $items = Cache::remember('nepal_loc_locals_d_' . $dist->id, $ttl, function () use ($dist) {
            return NepalLocalLevel::where('is_active', true)
                ->where('district_id', $dist->id)
                ->orderBy('name')
                ->get(['id', 'district_id', 'name', 'name_ne', 'level_type', 'total_wards', 'code']);
        });

        return $this->paginateCollection($request, $items);
    }

    public function apiShowLocalGovernment(int $id): JsonResponse
    {
        $local = NepalLocalLevel::with(['district:id,province_id,name,name_ne,code', 'district.province:id,name,name_ne,code'])
            ->find($id);

        if (!$local) {
            return response()->json(['message' => __('Local government not found.')], 404);
        }

        return response()->json(['data' => $local]);
    }
}

