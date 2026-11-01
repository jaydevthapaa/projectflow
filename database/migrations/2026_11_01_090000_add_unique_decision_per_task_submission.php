<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private const INDEX_NAME = 'approvals_one_decision_per_submission_unique';

    public function up(): void
    {
        $duplicatesExist = DB::table('approvals')
            ->select('task_submission_id')
            ->groupBy('task_submission_id')
            ->havingRaw('COUNT(*) > 1')
            ->exists();

        if ($duplicatesExist) {
            throw new \RuntimeException(
                'Cannot enforce one approval decision per submission: duplicate approval rows already exist. Reconcile those records before running this migration.'
            );
        }

        Schema::table('approvals', function (Blueprint $table): void {
            $table->unique('task_submission_id', self::INDEX_NAME);
        });
    }

    public function down(): void
    {
        Schema::table('approvals', function (Blueprint $table): void {
            $table->dropUnique(self::INDEX_NAME);
        });
    }
};
