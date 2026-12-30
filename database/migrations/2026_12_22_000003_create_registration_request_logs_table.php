<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * SG-1: decision history. Rows are only added, never changed or deleted (REG-07).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('registration_request_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('registration_request_id')->constrained('business_registration_requests');
            $table->string('action'); // submitted, documents_uploaded, information_requested, approved, rejected, cancelled
            $table->text('note')->nullable();
            $table->foreignId('super_admin_id')->nullable()->constrained('super_admins'); // null = the applicant
            $table->timestamp('created_at')->useCurrent();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('registration_request_logs');
    }
};
