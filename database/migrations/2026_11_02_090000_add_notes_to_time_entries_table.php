<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('time_entries', function (Blueprint $table): void {
            $table->text('notes')->nullable()->after('break_minutes');
            $table->index(['user_id', 'ended_at'], 'time_entries_user_ended_index');
        });
    }

    public function down(): void
    {
        Schema::table('time_entries', function (Blueprint $table): void {
            $table->dropIndex('time_entries_user_ended_index');
            $table->dropColumn('notes');
        });
    }
};
