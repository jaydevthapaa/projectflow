
<?php

use App\Enums\ApprovalDecision;
use App\Models\Approval;
use App\Models\TaskSubmission;
use Illuminate\Foundation\Testing\RefreshDatabase;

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

it('supports both approved workflow decisions', function () {
    $submission = TaskSubmission::factory()->create();

    foreach (ApprovalDecision::cases() as $decision) {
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
