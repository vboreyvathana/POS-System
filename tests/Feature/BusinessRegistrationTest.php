<?php

namespace Tests\Feature;

use App\Models\BusinessOwners;
use App\Models\BusinessRegistrationRequest;
use App\Models\SuperAdmin;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

/**
 * Module 2: Business Registration and Approval (REG-01 to REG-08).
 */
class BusinessRegistrationTest extends TestCase
{
    use RefreshDatabase;

    private function form(array $override = []): array
    {
        return array_merge([
            'business_name' => 'Sok Coffee',
            'applicant_name' => 'Sok Dara',
            'applicant_email' => 'dara@sokcoffee.test',
            'applicant_phone' => '012 345 678',
            'stores' => [
                ['store_name' => 'Sok Coffee BKK1', 'location_address' => 'Street 51, Phnom Penh'],
            ],
            'shareholders' => [
                ['full_name' => 'Sok Dara', 'email' => 'dara@sokcoffee.test', 'phone' => '012 345 678', 'ownership_percentage' => 60],
                ['full_name' => 'Chan Vanna', 'email' => 'vanna@sokcoffee.test', 'phone' => '098 765 432', 'ownership_percentage' => 40],
            ],
        ], $override);
    }

    /** Submit the form and return the saved request. */
    private function submit(array $override = []): BusinessRegistrationRequest
    {
        $reference = $this->postJson('/api/v1/registration-requests', $this->form($override))
            ->assertCreated()
            ->json('data.reference');

        return BusinessRegistrationRequest::where('reference', $reference)->firstOrFail();
    }

    private function actingAsRoot(): SuperAdmin
    {
        $root = SuperAdmin::create(['full_name' => 'Root', 'password_hash' => Hash::make('password')]);
        Sanctum::actingAs($root);

        return $root;
    }

    // REG-01

    public function test_applicant_submits_and_gets_a_reference(): void
    {
        $request = $this->submit();

        $this->assertSame('pending', $request->status->value);
        $this->assertStringStartsWith('REG-', $request->reference);
        $this->assertDatabaseHas('registration_request_logs', ['registration_request_id' => $request->id, 'action' => 'submitted']);
    }

    public function test_ownership_must_add_up_to_100(): void
    {
        $this->postJson('/api/v1/registration-requests', $this->form([
            'shareholders' => [['full_name' => 'A', 'email' => 'a@test.com', 'phone' => '1', 'ownership_percentage' => 70]],
        ]))->assertUnprocessable()->assertJsonValidationErrors('shareholders');
    }

    public function test_required_fields_are_checked(): void
    {
        $this->postJson('/api/v1/registration-requests', [])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['business_name', 'applicant_name', 'applicant_email', 'applicant_phone', 'shareholders']);
    }

    public function test_only_one_open_request_per_email(): void
    {
        $this->submit();

        $this->postJson('/api/v1/registration-requests', $this->form())
            ->assertUnprocessable()->assertJsonValidationErrors('applicant_email');
    }

    // REG-02, REG-03

    public function test_status_needs_reference_and_matching_email(): void
    {
        $request = $this->submit();

        $this->getJson("/api/v1/registration-requests/{$request->reference}?email=dara@sokcoffee.test")
            ->assertOk()->assertJsonPath('data.status', 'pending');

        $this->getJson("/api/v1/registration-requests/{$request->reference}?email=someone@else.test")
            ->assertNotFound();
    }

    public function test_applicant_can_cancel_but_not_twice(): void
    {
        $request = $this->submit();
        $url = "/api/v1/registration-requests/{$request->reference}/cancel";

        $this->postJson($url, ['email' => 'dara@sokcoffee.test'])
            ->assertOk()->assertJsonPath('data.status', 'cancelled');

        $this->postJson($url, ['email' => 'dara@sokcoffee.test'])->assertUnprocessable();
    }

    // REG-04, REG-05

    public function test_only_root_can_review(): void
    {
        $this->getJson('/api/v1/root/registration-requests')->assertUnauthorized();

        $owner = $this->makeOwner();
        Sanctum::actingAs($owner);
        $this->getJson('/api/v1/root/registration-requests')->assertForbidden();
    }

    public function test_root_lists_requests_oldest_first_with_meta(): void
    {
        $first = $this->submit();
        $this->submit(['applicant_email' => 'second@test.com']);
        $this->actingAsRoot();

        $this->getJson('/api/v1/root/registration-requests?status=pending')
            ->assertOk()
            ->assertJsonPath('data.0.id', $first->id)
            ->assertJsonPath('meta.total', 2);
    }

    public function test_root_asks_for_information_then_applicant_uploads(): void
    {
        Storage::fake('local');
        $request = $this->submit();
        $this->actingAsRoot();

        $this->postJson("/api/v1/root/registration-requests/{$request->id}/request-information", ['message' => 'Send your business license'])
            ->assertOk()->assertJsonPath('data.status', 'additional_information_required');

        $this->post("/api/v1/registration-requests/{$request->reference}/documents", [
            'email' => 'dara@sokcoffee.test',
            'files' => [UploadedFile::fake()->create('license.pdf', 100, 'application/pdf')],
        ], ['Accept' => 'application/json'])
            ->assertOk()
            ->assertJsonPath('data.status', 'pending')
            ->assertJsonCount(1, 'data.documents');

        Storage::disk('local')->assertExists($request->documents()->first()->file_path);
    }

    // REG-06

    public function test_root_approves_and_the_business_is_created(): void
    {
        $request = $this->submit();
        $root = $this->actingAsRoot();

        $this->postJson("/api/v1/root/registration-requests/{$request->id}/approve", ['note' => 'All good'])
            ->assertOk()
            ->assertJsonPath('data.business_name', 'Sok Coffee')
            ->assertJsonCount(1, 'data.stores')
            ->assertJsonCount(2, 'data.ownerships');

        $request->refresh();
        $this->assertSame('approved', $request->status->value);
        $this->assertSame($root->id, $request->reviewed_by);
        $this->assertNotNull($request->reviewed_at);

        $owner = BusinessOwners::firstOrFail();
        $this->assertSame($root->id, $owner->created_by_root_id);
        $this->assertSame('dara@sokcoffee.test', $owner->contact->email);
        $this->assertSame($owner->id, $request->owner_id);
        $this->assertDatabaseCount('shareholders', 2);
        $this->assertDatabaseCount('owner_shareholders', 2);

        // Cannot approve twice
        $this->postJson("/api/v1/root/registration-requests/{$request->id}/approve")->assertUnprocessable();
    }

    // REG-07

    public function test_root_rejects_with_reason_and_history_is_kept(): void
    {
        $request = $this->submit();
        $this->actingAsRoot();

        $this->postJson("/api/v1/root/registration-requests/{$request->id}/reject", [])
            ->assertUnprocessable()->assertJsonValidationErrors('reason');

        $this->postJson("/api/v1/root/registration-requests/{$request->id}/reject", ['reason' => 'Documents are not valid'])
            ->assertOk()->assertJsonPath('data.status', 'rejected');

        $this->getJson("/api/v1/root/registration-requests/{$request->id}")
            ->assertOk()
            ->assertJsonPath('data.logs.0.action', 'submitted')
            ->assertJsonPath('data.logs.1.action', 'rejected');

        $this->assertDatabaseCount('business_owners', 0);
    }

    private function makeOwner(): BusinessOwners
    {
        $contact = \App\Models\ContactInfo::create(['phone_number' => '011', 'email' => 'owner@test.com']);

        return BusinessOwners::create([
            'full_name' => 'Owner', 'password_hash' => Hash::make('password'),
            'contact_id' => $contact->id, 'business_name' => 'Shop', 'status' => 'active',
        ]);
    }
}
