<?php

namespace App\Http\Controllers\Root;

use App\Enums\RegistrationStatus;
use App\Http\Controllers\Controller;
use App\Models\BusinessRegistrationRequest;
use App\Models\RegistrationDocument;
use App\Services\RegistrationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * ROOT reviews registration requests (REG-04 to REG-07).
 * All routes here use auth:sanctum + account:root.
 */
class RegistrationReviewController extends Controller
{
    public function __construct(private RegistrationService $service) {}

    /** GET /api/v1/root/registration-requests?status=pending&per_page=20  (oldest first) */
    public function index(Request $request): JsonResponse
    {
        $request->validate([
            'status' => ['nullable', Rule::enum(RegistrationStatus::class)],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:100'],
        ]);

        $page = BusinessRegistrationRequest::query()
            ->when($request->status, fn ($q, $status) => $q->where('status', $status))
            ->oldest()
            ->paginate($request->integer('per_page', 20));

        return response()->json([
            'data' => $page->items(),
            'meta' => [
                'current_page' => $page->currentPage(),
                'per_page' => $page->perPage(),
                'total' => $page->total(),
                'last_page' => $page->lastPage(),
            ],
        ]);
    }

    /** GET /api/v1/root/registration-requests/{id} : info, shareholders, documents and history */
    public function show(BusinessRegistrationRequest $registrationRequest): JsonResponse
    {
        return response()->json([
            'data' => $registrationRequest->load(['documents', 'logs.superAdmin:id,full_name', 'reviewer:id,full_name']),
        ]);
    }

    /** GET /api/v1/root/registration-requests/{id}/documents/{document} : download one file */
    public function downloadDocument(BusinessRegistrationRequest $registrationRequest, RegistrationDocument $document): StreamedResponse
    {
        return Storage::disk('local')->download($document->file_path, $document->original_name);
    }

    /** POST /api/v1/root/registration-requests/{id}/request-information  { "message": "..." } */
    public function requestInformation(Request $request, BusinessRegistrationRequest $registrationRequest): JsonResponse
    {
        $data = $request->validate(['message' => ['required', 'string', 'max:2000']]);

        return response()->json([
            'data' => $this->service->requestInformation($registrationRequest, $request->user(), $data['message']),
        ]);
    }

    /** POST /api/v1/root/registration-requests/{id}/approve  { "note": "optional" } */
    public function approve(Request $request, BusinessRegistrationRequest $registrationRequest): JsonResponse
    {
        $data = $request->validate(['note' => ['nullable', 'string', 'max:2000']]);

        $owner = $this->service->approve($registrationRequest, $request->user(), $data['note'] ?? null);

        return response()->json([
            'message' => 'Approved. The business account is now active.',
            'data' => $owner->load(['contact', 'stores', 'ownerships.shareholder']),
        ]);
    }

    /** POST /api/v1/root/registration-requests/{id}/reject  { "reason": "required" } */
    public function reject(Request $request, BusinessRegistrationRequest $registrationRequest): JsonResponse
    {
        $data = $request->validate(['reason' => ['required', 'string', 'max:2000']]);

        return response()->json([
            'data' => $this->service->reject($registrationRequest, $request->user(), $data['reason']),
        ]);
    }
}
