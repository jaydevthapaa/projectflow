<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('task_attachments', function (Blueprint $table): void {
            $table->string('original_name')->nullable()->after('path');
            $table->string('mime_type', 255)->nullable()->after('original_name');
            $table->unsignedBigInteger('size')->nullable()->after('mime_type');
            $table->timestamp('uploaded_at')->nullable()->after('size');
            $table->string('disk')->default('private')->change();
        });
    }

    public function down(): void
    {
        Schema::table('task_attachments', function (Blueprint $table): void {
            $table->string('disk')->default('public')->change();
            $table->dropColumn([
                'original_name',
                'mime_type',
                'size',
                'uploaded_at',
            ]);
        });
    }
};
