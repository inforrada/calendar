<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('booking_links', function (Blueprint $table): void {
            $table->id();
            $table->ulid('ulid')->unique();
            $table->string('slug', 120)->unique();
            $table->string('title');
            $table->text('description')->nullable();
            $table->unsignedSmallInteger('duration_minutes')->default(30);
            $table->unsignedSmallInteger('buffer_before_minutes')->default(0);
            $table->unsignedSmallInteger('buffer_after_minutes')->default(0);
            $table->unsignedInteger('min_notice_minutes')->default(60);
            $table->unsignedSmallInteger('max_days_ahead')->default(30);
            $table->string('attribution_strategy', 32)->default('fixed');
            $table->unsignedBigInteger('last_assigned_user_id')->nullable();
            $table->json('custom_fields')->nullable();
            $table->boolean('is_active')->default(true)->index();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('booking_link_user', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('booking_link_id')->constrained('booking_links')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->unsignedSmallInteger('weight')->default(1);
            $table->unsignedSmallInteger('position')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->unique(['booking_link_id', 'user_id']);
        });

        Schema::create('availability_rules', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->unsignedTinyInteger('day_of_week'); // 1 (Monday) to 7 (Sunday), ISO-8601
            $table->time('start_time');
            $table->time('end_time');
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->index(['user_id', 'day_of_week', 'is_active']);
        });

        Schema::create('google_accounts', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->unique()->constrained('users')->cascadeOnDelete();
            $table->string('google_email')->nullable();
            $table->string('calendar_id')->default('primary');
            $table->text('access_token');
            $table->text('refresh_token')->nullable();
            $table->timestamp('token_expires_at')->nullable();
            $table->string('webhook_channel_id')->nullable()->index();
            $table->string('webhook_resource_id')->nullable();
            $table->timestamp('webhook_expires_at')->nullable();
            $table->string('sync_token')->nullable();
            $table->boolean('is_active')->default(true)->index();
            $table->timestamps();
        });

        Schema::create('appointments', function (Blueprint $table): void {
            $table->id();
            $table->ulid('ulid')->unique();
            $table->foreignId('booking_link_id')->constrained('booking_links')->cascadeOnDelete();
            $table->foreignId('assigned_user_id')->constrained('users')->cascadeOnDelete();
            $table->string('status', 32)->default('confirmed')->index();
            $table->dateTime('starts_at');
            $table->dateTime('ends_at');
            $table->string('invitee_name');
            $table->string('invitee_email')->index();
            $table->string('invitee_phone', 40)->nullable();
            $table->string('invitee_company')->nullable();
            $table->string('invitee_website')->nullable();
            $table->string('invitee_timezone', 64)->default('Europe/Madrid');
            $table->json('custom_answers')->nullable();
            $table->json('attribution_metadata')->nullable();
            $table->string('google_event_id')->nullable()->index();
            $table->text('cancellation_reason')->nullable();
            $table->timestamp('cancelled_at')->nullable();
            $table->timestamps();

            $table->index(['assigned_user_id', 'status', 'starts_at', 'ends_at'], 'appointments_slot_lookup_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('appointments');
        Schema::dropIfExists('google_accounts');
        Schema::dropIfExists('availability_rules');
        Schema::dropIfExists('booking_link_user');
        Schema::dropIfExists('booking_links');
    }
};

