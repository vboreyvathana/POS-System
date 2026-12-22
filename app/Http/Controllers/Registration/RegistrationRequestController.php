<?php

namespace App\Http\Controllers\Registration;

use App\Http\Controllers\Controller;
use App\Models\BusinessRegistrationRequest;
use App\Models\BusinessOwners;
use App\Services\RegistrationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/**
 * Public API for the applicant (no login yet).
 * They follow their request with the reference code + their email (REG-02).
 */
class RegistrationRequestController extends Controller
{
    public function __construct(private RegistrationService $service) {}

    /** POST /api/v1/registration-requests  (REG-01) */
    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'business_name' => ['required', 'string', 'max:255'],

            'applicant_name' => ['required', 'string', 'max:255'],
            'applicant_email' => [
                'required', 'email', 'max:255',
                // only one open request per email at a time
                Rule::unique('business_registration_requests', 'applicant_email')
                    ->where(fn ($q) => $q->whereIn('status', ['pending', 'additional_information_required'])),
            ],
            'applicant_phone' => ['required', 'string', 'max:50'],

            'stores' => ['nullable', 'array', 'max:20'],
            'stores.*.store_name' => ['required', 'string', 'max:255'],
            'stores.*.location_address' => ['required', 'string', 'max:255'],

            // Every shareholder gets a login (D-1), so email is required
            'shareholders' => ['required', 'array', 'min:1', 'max:50'],
            'shareholders.*.full_name' => ['required', 'string', 'max:255'],
            'shareholders.*.email' => ['required', 'email', 'max:255', 'distinct:ignore_case'],
            'shareholders.*.phone' => ['required', 'string', 'max:50'],
            'shareholders.*.ownership_percentage' => ['required', 'numeric', 'decimal:0,2', 'gt:0', 'max:100'],
        ]);

        $data['applicant_email'] = strtolower($data['applicant_email']);

        // One business = one business_owners row (A-1), so an owner cannot apply twice
        $alreadyOwner = BusinessOwners::whereHas('contact', fn ($q) => $q->where('email', $data['applicant_email']))->exists();
        if ($alreadyOwner) {
            throw ValidationException::withMessages([
                'applicant_email' => 'This email already belongs to a business owner.',
            ]);
        }

        // Ownership must add up to exactly 100%
        $total = round(collect($data['shareholders'])->sum('ownership_percentage'), 2);
        if ($total != 100) {
            throw ValidationException::withMessages([
                'shareholders' => "Ownership must add up to 100%. Now it is {$total}%.",
            ]);
        }

        $registration = $this->service->submit($data);

        return response()->json([
            'message' => 'Request sent. Keep your reference code to check the status.',
            'data' => $registration,
        ], 201);
    }

    /** GET /api/v1/registration-requests/{reference}?email=...  (REG-02) */
    public function show(Request $request, string $reference): JsonResponse
    {
        $registration = $this->findForApplicant($request, $reference);

        return response()->json(['data' => $registration->load('documents')]);
    }

    /** POST /api/v1/registration-requests/{reference}/documents  (multipart: email, files[]) */
    public function uploadDocuments(Request $request, string $reference): JsonResponse
    {
        $registration = $this->findForApplicant($request, $reference);

        $request->validate([
            'files' => ['required', 'array', 'min:1', 'max:10'],
            'files.*' => ['file', 'mimes:pdf,jpg,jpeg,png', 'max:10240'], // 10 MB each (NFR-SEC-10)
        ]);

        $registration = $this->service->addDocuments($registration, $request->file('files'));

        return response()->json(['data' => $registration->load('documents')]);
    }

    /** POST /api/v1/registration-requests/{reference}/cancel  (REG-03) */
    public function cancel(Request $request, string $reference): JsonResponse
    {
        $registration = $this->findForApplicant($request, $reference);

        return response()->json(['data' => $this->service->cancel($registration)]);
    }

    /** Reference AND email must match, otherwise 404 (do not reveal that the reference exists). */
    private function findForApplicant(Request $request, string $reference): BusinessRegistrationRequest
    {
        $request->validate(['email' => ['required', 'email']]);

        return BusinessRegistrationRequest::where('reference', $reference)
            ->where('applicant_email', strtolower($request->input('email')))
            ->firstOrFail();
    }
}
