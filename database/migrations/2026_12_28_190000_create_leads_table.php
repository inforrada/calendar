<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('leads', function (Blueprint $table): void {
            $table->id();
            $table->ulid('ulid')->unique();
            $table->foreignId('owner_user_id')->constrained('users')->cascadeOnDelete();
            $table->string('status', 32)->default('pending_validation')->index();
            $table->string('source', 32)->default('manual')->index();
            $table->string('source_appointment_ulid', 26)->nullable()->index();

            $table->string('contact_name');
            $table->string('email');
            $table->string('phone', 40)->nullable();
            $table->string('company_name')->nullable();
            $table->string('website')->nullable();
            $table->text('private_notes')->nullable();
            $table->json('attribution_metadata')->nullable();

            // Normalized & indexed columns for fast duplicate verification
            $table->string('normalized_email')->index();
            $table->string('email_domain')->nullable()->index();
            $table->string('normalized_domain')->nullable()->index();
            $table->string('normalized_phone', 32)->nullable()->index();
            $table->string('normalized_company_name')->nullable()->index();

            // Admin validation audit
            $table->foreignId('validated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('validated_at')->nullable();
            $table->text('rejection_reason')->nullable();

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('leads');
    }
};

