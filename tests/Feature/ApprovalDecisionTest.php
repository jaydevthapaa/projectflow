
<?php

use App\Enums\ApprovalDecision;
use App\Models\Approval;
use App\Models\TaskSubmission;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Database\QueryException;

uses(RefreshDatabase::class);

it('casts approval decisions to the backed enum', function () {
    $submission = TaskSubmission::factory()->create();

    $approval = Approval::create([
        'task_submission_id' => $submission->id,
        'decision' => ApprovalDecision::Approved,
        'comment' => 'Work approved.',
        'reviewed_at' => now(),
    ]);

    expect($approval->fresh()->decision)
        ->toBe(ApprovalDecision::Approved);
});

it('supports both approved workflow decisions on separate submissions', function () {
    foreach (ApprovalDecision::cases() as $decision) {
        $submission = TaskSubmission::factory()->create();

        $approval = Approval::create([
            'task_submission_id' => $submission->id,
            'decision' => $decision,
            'reviewed_at' => now(),
        ]);

        expect($approval->fresh()->decision)->toBe($decision);
    }

    expect(ApprovalDecision::cases())->toHaveCount(2);
});

it('rejects unsupported approval decisions', function () {
    $submission = TaskSubmission::factory()->create();

    expect(fn() => Approval::create([
        'task_submission_id' => $submission->id,
        'decision' => 'pending_unknown',
    ]))->toThrow(ValueError::class);
});


it('enforces one approval decision per submission', function () {
    $submission = TaskSubmission::factory()->create();

    Approval::factory()->approved()->create([
        'task_submission_id' => $submission->getKey(),
    ]);

    expect(fn () => Approval::factory()->changesRequested()->create([
        'task_submission_id' => $submission->getKey(),
    ]))->toThrow(QueryException::class);
});
