<?php

namespace App\Http\Controllers\Business;

use App\Enums\StoreStatus;
use App\Http\Controllers\Controller;
use App\Models\BusinessOwners;
use App\Models\Stores;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * BIZ-02 to BIZ-05: the owner manages their stores.
 * Every store is looked up through $owner->stores(), so a store of another
 * business gives 404, even if someone guesses its id (AUTH-05).
 */
class StoreController extends Controller
{
    /** GET /api/v1/stores?status=active */
    public function index(Request $request): JsonResponse
    {
        $request->validate(['status' => ['nullable', 'in:active,inactive']]);

        $stores = $this->owner($request)->stores()
            ->when($request->status, fn ($q, $status) => $q->where('status', $status))
            ->orderBy('store_name')
            ->get();

        return response()->json(['data' => $stores]);
    }

    /** POST /api/v1/stores */
    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'store_name' => ['required', 'string', 'max:255'],
            'location_address' => ['required', 'string', 'max:255'],
        ]);

        // TODO (Platform Administration): return 409 when the subscription's store limit is reached (BIZ-02, ADM-04)

        $store = $this->owner($request)->stores()->create([...$data, 'status' => StoreStatus::Active]);

        return response()->json(['data' => $store], 201);
    }

    /** GET /api/v1/stores/{id} */
    public function show(Request $request, string $id): JsonResponse
    {
        return response()->json(['data' => $this->findStore($request, $id)]);
    }

    /** PUT /api/v1/stores/{id} */
    public function update(Request $request, string $id): JsonResponse
    {
        $store = $this->findStore($request, $id);

        $data = $request->validate([
            'store_name' => ['sometimes', 'required', 'string', 'max:255'],
            'location_address' => ['sometimes', 'required', 'string', 'max:255'],
        ]);

        $store->update($data);

        return response()->json(['data' => $store]);
    }

    /** POST /api/v1/stores/{id}/deactivate : never deleted, history is kept (BIZ-04) */
    public function deactivate(Request $request, string $id): JsonResponse
    {
        $store = $this->findStore($request, $id);
        $store->update(['status' => StoreStatus::Inactive]);

        return response()->json(['data' => $store]);
    }

    /** POST /api/v1/stores/{id}/reactivate */
    public function reactivate(Request $request, string $id): JsonResponse
    {
        $store = $this->findStore($request, $id);
        $store->update(['status' => StoreStatus::Active]);

        return response()->json(['data' => $store]);
    }

    private function owner(Request $request): BusinessOwners
    {
        return $request->user();
    }

    private function findStore(Request $request, string $id): Stores
    {
        return $this->owner($request)->stores()->findOrFail($id);
    }
}
