<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('appointments', function (Blueprint $table): void {
            $table->foreignId('calendar_owner_id')
                ->nullable()
                ->after('booking_link_id')
                ->constrained('users')
                ->nullOnDelete();

            $table->index(['calendar_owner_id', 'status', 'starts_at', 'ends_at'], 'appointments_calendar_owner_slot_idx');
        });

        // Backfill existing appointments using booking_links.created_by (fallback to assigned_user_id)
        DB::statement('
            UPDATE appointments a
            INNER JOIN booking_links bl ON bl.id = a.booking_link_id
            SET a.calendar_owner_id = COALESCE(bl.created_by, a.assigned_user_id)
            WHERE a.calendar_owner_id IS NULL
        ');
    }

    public function down(): void
    {
        Schema::table('appointments', function (Blueprint $table): void {
            $table->dropIndex('appointments_calendar_owner_slot_idx');
            $table->dropConstrainedForeignId('calendar_owner_id');
        });
    }
};

