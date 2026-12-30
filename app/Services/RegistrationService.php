<?php

namespace App\Services;

use App\Enums\BusinessStatus;
use App\Enums\RegistrationStatus;
use App\Enums\StoreStatus;
use App\Models\BusinessOwners;
use App\Models\BusinessRegistrationRequest;
use App\Models\ContactInfo;
use App\Models\Shareholders;
use App\Models\SuperAdmin;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Business logic for Business Registration and Approval (Detailed Requirements section 2).
 * Controllers check the input, this class does the work.
 */
class RegistrationService
{
    /** REG-01: save the request as "pending" and give back a reference code. */
    public function submit(array $data): BusinessRegistrationRequest
    {
        return DB::transaction(function () use ($data) {
            $request = BusinessRegistrationRequest::create([
                ...$data,
                'reference' => $this->newReference(),
                'status' => RegistrationStatus::Pending,
            ]);

            $this->log($request, 'submitted');

            return $request;
        });
    }

    /**
     * REG-02: the applicant uploads documents.
     * If ROOT had asked for more information, the request goes back to "pending".
     *
     * @param  UploadedFile[]  $files
     */
    public function addDocuments(BusinessRegistrationRequest $request, array $files): BusinessRegistrationRequest
    {
        $this->mustBeOpen($request);

        return DB::transaction(function () use ($request, $files) {
            foreach ($files as $file) {
                $request->documents()->create([
                    'original_name' => $file->getClientOriginalName(),
                    'file_path' => $file->store("registration-documents/{$request->id}", 'local'),
                ]);
            }

            if ($request->status === RegistrationStatus::AdditionalInformationRequired) {
                $request->update(['status' => RegistrationStatus::Pending]);
            }

            $this->log($request, 'documents_uploaded', count($files).' file(s)');

            return $request;
        });
    }

    /** REG-03: the applicant withdraws the request. */
    public function cancel(BusinessRegistrationRequest $request): BusinessRegistrationRequest
    {
        $this->mustBeOpen($request);

        $request->update(['status' => RegistrationStatus::Cancelled]);
        $this->log($request, 'cancelled');

        return $request;
    }

    /** REG-05: ROOT asks for more documents. */
    public function requestInformation(BusinessRegistrationRequest $request, SuperAdmin $root, string $message): BusinessRegistrationRequest
    {
        $this->mustBeOpen($request);

        $request->update([
            'status' => RegistrationStatus::AdditionalInformationRequired,
            'information_request' => $message,
        ]);
        $this->log($request, 'information_requested', $message, $root);

        return $request;
    }

    /** REG-07: ROOT rejects with a reason. The request and its history are kept. */
    public function reject(BusinessRegistrationRequest $request, SuperAdmin $root, string $reason): BusinessRegistrationRequest
    {
        $this->mustBeOpen($request);

        $request->update([
            'status' => RegistrationStatus::Rejected,
            'decision_reason' => $reason,
            'reviewed_by' => $root->id,
            'reviewed_at' => now(),
        ]);
        $this->log($request, 'rejected', $reason, $root);

        return $request;
    }

    /**
     * REG-06: ROOT approves.
     * In ONE database transaction we create: the owner's contact_info, the business_owners row,
     * the stores from the form, and the shareholder accounts with their percentages.
     * If anything fails, nothing is saved.
     */
    public function approve(BusinessRegistrationRequest $request, SuperAdmin $root, ?string $note = null): BusinessOwners
    {
        return DB::transaction(function () use ($request, $root, $note) {
            // Lock the row so two admins cannot approve the same request at the same time
            $request = BusinessRegistrationRequest::lockForUpdate()->findOrFail($request->id);
            $this->mustBeOpen($request);

            $ownerContact = $this->findOrCreateContact($request->applicant_email, $request->applicant_phone);

            if (BusinessOwners::where('contact_id', $ownerContact->id)->exists()) {
                throw ValidationException::withMessages([
                    'applicant_email' => 'This email already belongs to a business owner.',
                ]);
            }

            $owner = BusinessOwners::create([
                'full_name' => $request->applicant_name,
                // No password is chosen yet. The owner sets one with the
                // "forgot / reset password" link from the Authentication module (AUTH-03).
                'password_hash' => $this->unusablePassword(),
                'created_by_root_id' => $root->id,
                'contact_id' => $ownerContact->id,
                'business_name' => $request->business_name,
                'status' => BusinessStatus::Active,
            ]);

            foreach ($request->stores ?? [] as $store) {
                $owner->stores()->create([
                    'store_name' => $store['store_name'],
                    'location_address' => $store['location_address'],
                    'status' => StoreStatus::Active,
                ]);
            }

            foreach ($request->shareholders as $row) {
                $contact = $this->findOrCreateContact($row['email'], $row['phone']);

                // A shareholder can already exist (shares in another business): reuse the account
                $shareholder = Shareholders::firstOrCreate(
                    ['contact_id' => $contact->id],
                    ['full_name' => $row['full_name'], 'password_hash' => $this->unusablePassword()],
                );

                $owner->ownerships()->create([
                    'shareholder_id' => $shareholder->id,
                    'ownership_percentage' => $row['ownership_percentage'],
                    'ownership_start_at' => now(),
                    'ownership_status' => 'active',
                ]);
            }

            $request->update([
                'status' => RegistrationStatus::Approved,
                'decision_reason' => $note,
                'reviewed_by' => $root->id,
                'reviewed_at' => now(),
                'owner_id' => $owner->id,
            ]);
            $this->log($request, 'approved', $note, $root);

            // TODO (other modules): create the initial subscription (ADM-04)
            // and send the set-password links (AUTH-03).

            return $owner;
        });
    }

    /** contact_infos.email is unique, so one email = one contact row. */
    private function findOrCreateContact(string $email, string $phone): ContactInfo
    {
        return ContactInfo::firstOrCreate(['email' => strtolower($email)], ['phone_number' => $phone]);
    }

    /** A random hash nobody knows, so the account cannot log in until a password is set. */
    private function unusablePassword(): string
    {
        return Hash::make(Str::random(64));
    }

    private function newReference(): string
    {
        do {
            $reference = 'REG-'.strtoupper(Str::random(10));
        } while (BusinessRegistrationRequest::where('reference', $reference)->exists());

        return $reference;
    }

    private function mustBeOpen(BusinessRegistrationRequest $request): void
    {
        if (! $request->status->isOpen()) {
            throw ValidationException::withMessages([
                'status' => "This request is already {$request->status->value}.",
            ]);
        }
    }

    private function log(BusinessRegistrationRequest $request, string $action, ?string $note = null, ?SuperAdmin $by = null): void
    {
        $request->logs()->create([
            'action' => $action,
            'note' => $note,
            'super_admin_id' => $by?->id,
        ]);
    }
}
