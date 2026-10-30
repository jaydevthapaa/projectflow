
<?php

use App\Models\TimeEntry;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;


uses(RefreshDatabase::class);

it('calculates total minutes after excluding breaks', function () {
    $start = Carbon::parse('2026-10-27 09:00:00');

    $entry = TimeEntry::factory()->create([
        'started_at' => $start,
        'break_minutes' => 15,
    ]);

    $entry->finalize($start->copy()->addMinutes(90));

    expect($entry->total_minutes)->toBe(75)
        ->and($entry->ended_at->toDateTimeString())
        ->toBe('2026-10-27 10:30:00');
});

it('rejects an end time before the start time', function () {
    $start = Carbon::parse('2026-10-27 09:00:00');

    $entry = TimeEntry::factory()->create([
        'started_at' => $start,
    ]);

    expect(fn() => $entry->finalize(
        $start->copy()->subMinute()
    ))->toThrow(InvalidArgumentException::class);
});

it('rejects break time exceeding elapsed time', function () {
    $start = Carbon::parse('2026-10-27 09:00:00');

    $entry = TimeEntry::factory()->create([
        'started_at' => $start,
        'break_minutes' => 60,
    ]);

    expect(fn() => $entry->finalize(
        $start->copy()->addMinutes(30)
    ))->toThrow(InvalidArgumentException::class);
});

it('prevents finalizing an entry twice', function () {
    $start = Carbon::parse('2026-10-27 09:00:00');

    $entry = TimeEntry::factory()->create([
        'started_at' => $start,
    ]);

    $entry->finalize($start->copy()->addHour());

    expect(fn() => $entry->finalize(
        $start->copy()->addHours(2)
    ))->toThrow(LogicException::class);
});

it('finalizes time entries created with the finalized factory state', function () {
    $entry = TimeEntry::factory()->finalized()->create();

    expect($entry->ended_at)->not->toBeNull()
        ->and($entry->total_minutes)->toBeGreaterThan(0);
});
