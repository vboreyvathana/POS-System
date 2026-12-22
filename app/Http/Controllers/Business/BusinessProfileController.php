<?php

namespace App\Http\Controllers\Business;

use App\Http\Controllers\Controller;
use App\Models\BusinessOwners;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

/**
 * BIZ-01: the owner views and edits their business.
 * The business is always taken from the token, never from the URL (API conventions: scoping).
 */
class BusinessProfileController extends Controller
{
    /** GET /api/v1/business */
    public function show(Request $request): JsonResponse
    {
        return response()->json(['data' => $this->profile($request->user())]);
    }

    /** PUT /api/v1/business */
    public function update(Request $request): JsonResponse
    {
        /** @var BusinessOwners $owner */
        $owner = $request->user();

        $data = $request->validate([
            'business_name' => ['sometimes', 'required', 'string', 'max:255'],
            'full_name' => ['sometimes', 'required', 'string', 'max:255'],
            'phone_number' => ['sometimes', 'required', 'string', 'max:50'],
            // The new email must stay unique in contact_infos
            'email' => ['sometimes', 'required', 'email', 'max:255', Rule::unique('contact_infos', 'email')->ignore($owner->contact_id)],
        ]);

        DB::transaction(function () use ($owner, $data) {
            $owner->update(collect($data)->only(['business_name', 'full_name'])->all());

            // Phone and email live in contact_infos
            $contact = collect($data)->only(['phone_number', 'email'])->all();
            if (isset($contact['email'])) {
                $contact['email'] = strtolower($contact['email']);
            }
            if ($contact) {
                $owner->contact()->update($contact);
            }
        });

        return response()->json(['data' => $this->profile($owner->fresh())]);
    }

    private function profile(BusinessOwners $owner): array
    {
        $owner->load('contact');

        return [
            'owner_id' => $owner->id,
            'business_name' => $owner->business_name,
            'full_name' => $owner->full_name,
            'phone_number' => $owner->contact?->phone_number,
            'email' => $owner->contact?->email,
            'status' => $owner->status,
            'stores_count' => $owner->stores()->count(),
            'created_at' => $owner->created_at,
        ];
    }
}
