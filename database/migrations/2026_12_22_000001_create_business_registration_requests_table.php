<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * SG-1: a business asks to use the platform. ROOT reviews it (Detailed Requirements section 2).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('business_registration_requests', function (Blueprint $table) {
            $table->id();

            // Reference code given to the applicant. They use it + their email to follow the request.
            $table->string('reference', 20)->unique();

            $table->string('business_name');

            // The representative (becomes the business_owners account when approved)
            $table->string('applicant_name');
            $table->string('applicant_email');
            $table->string('applicant_phone');

            // As sent in the form:
            // shareholders: [{full_name, email, phone, ownership_percentage}]
            // stores:       [{store_name, location_address}]
            $table->json('shareholders');
            $table->json('stores')->nullable();

            // Review
            $table->string('status')->default('pending')->index(); // see App\Enums\RegistrationStatus
            $table->text('information_request')->nullable();         // what ROOT asked for
            $table->text('decision_reason')->nullable();             // approve note / reject reason
            $table->foreignId('reviewed_by')->nullable()->constrained('super_admins');
            $table->timestamp('reviewed_at')->nullable();

            // The business created on approval
            $table->foreignId('owner_id')->nullable()->constrained('business_owners');

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('business_registration_requests');
    }
};
