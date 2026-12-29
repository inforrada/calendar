<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('deal_activities', function (Blueprint $table): void {
            $table->foreignId('stage_id')
                ->nullable()
                ->after('deal_id')
                ->constrained('pipeline_stages')
                ->nullOnDelete();

            $table->boolean('is_planned')
                ->default(false)
                ->after('type')
                ->index();

            $table->index(['is_planned', 'completed_at', 'due_at'], 'deal_activities_reminders_idx');
        });
    }

    public function down(): void
    {
        Schema::table('deal_activities', function (Blueprint $table): void {
            $table->dropIndex('deal_activities_reminders_idx');
            $table->dropColumn('is_planned');
            $table->dropConstrainedForeignId('stage_id');
        });
    }
};

