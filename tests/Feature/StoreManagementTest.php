<?php

namespace Tests\Feature;

use App\Models\BusinessOwners;
use App\Models\ContactInfo;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

/**
 * Module 3: Business and Store Management (BIZ-01 to BIZ-05).
 */
class StoreManagementTest extends TestCase
{
    use RefreshDatabase;

    private function makeOwner(string $email, string $status = 'active'): BusinessOwners
    {
        $contact = ContactInfo::create(['phone_number' => '012 000 000', 'email' => $email]);

        return BusinessOwners::create([
            'full_name' => 'Owner '.$email,
            'password_hash' => Hash::make('password'),
            'contact_id' => $contact->id,
            'business_name' => 'Shop of '.$email,
            'status' => $status,
        ]);
    }

    // BIZ-01

    public function test_owner_views_and_updates_business_profile(): void
    {
        $owner = $this->makeOwner('a@test.com');
        Sanctum::actingAs($owner);

        $this->getJson('/api/v1/business')
            ->assertOk()
            ->assertJsonPath('data.email', 'a@test.com')
            ->assertJsonPath('data.status', 'active');

        $this->putJson('/api/v1/business', ['business_name' => 'New Name', 'phone_number' => '099 111 222'])
            ->assertOk()
            ->assertJsonPath('data.business_name', 'New Name')
            ->assertJsonPath('data.phone_number', '099 111 222');
    }

    public function test_new_email_must_be_unique(): void
    {
        $this->makeOwner('taken@test.com');
        Sanctum::actingAs($this->makeOwner('a@test.com'));

        $this->putJson('/api/v1/business', ['email' => 'taken@test.com'])
            ->assertUnprocessable()->assertJsonValidationErrors('email');
    }

    // BIZ-02, BIZ-03, BIZ-04, BIZ-05

    public function test_owner_creates_edits_deactivates_and_reactivates_a_store(): void
    {
        Sanctum::actingAs($this->makeOwner('a@test.com'));

        $id = $this->postJson('/api/v1/stores', ['store_name' => 'Branch 1', 'location_address' => 'Street 271'])
            ->assertCreated()->json('data.id');

        $this->getJson('/api/v1/stores')->assertOk()->assertJsonCount(1, 'data');

        $this->putJson("/api/v1/stores/{$id}", ['store_name' => 'Branch One'])
            ->assertOk()->assertJsonPath('data.store_name', 'Branch One');

        $this->postJson("/api/v1/stores/{$id}/deactivate")
            ->assertOk()->assertJsonPath('data.status', 'inactive');

        $this->postJson("/api/v1/stores/{$id}/reactivate")
            ->assertOk()->assertJsonPath('data.status', 'active');

        $this->assertDatabaseCount('stores', 1); // never deleted
    }

    public function test_store_name_and_address_are_required(): void
    {
        Sanctum::actingAs($this->makeOwner('a@test.com'));

        $this->postJson('/api/v1/stores', [])
            ->assertUnprocessable()->assertJsonValidationErrors(['store_name', 'location_address']);
    }

    // AUTH-05: isolation between businesses

    public function test_owner_cannot_reach_another_business_store(): void
    {
        $other = $this->makeOwner('other@test.com');
        $otherStore = $other->stores()->create(['store_name' => 'Other', 'location_address' => 'X']);

        Sanctum::actingAs($this->makeOwner('a@test.com'));

        $this->getJson("/api/v1/stores/{$otherStore->id}")->assertNotFound();
        $this->putJson("/api/v1/stores/{$otherStore->id}", ['store_name' => 'Hacked'])->assertNotFound();
        $this->postJson("/api/v1/stores/{$otherStore->id}/deactivate")->assertNotFound();
        $this->getJson('/api/v1/stores')->assertOk()->assertJsonCount(0, 'data');
    }

    public function test_suspended_business_is_blocked(): void
    {
        Sanctum::actingAs($this->makeOwner('a@test.com', 'suspended'));

        $this->getJson('/api/v1/stores')->assertForbidden();
        $this->getJson('/api/v1/business')->assertForbidden();
    }

    public function test_guest_is_blocked(): void
    {
        $this->getJson('/api/v1/stores')->assertUnauthorized();
    }
}
