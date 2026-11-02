<?php

namespace App\Console\Commands;

use App\Models\TaskAttachment;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Throwable;

class SecureLegacyAttachments extends Command
{
    protected $signature = 'attachments:secure-legacy {--dry-run : Show legacy attachments without moving files}';

    protected $description = 'Move existing non-private attachment files to the private disk.';

    public function handle(): int
    {
        $attachments = TaskAttachment::query()
            ->where('disk', '!=', 'private')
            ->orderBy('id');

        if ($this->option('dry-run')) {
            $this->table(
                ['ID', 'Disk', 'Path'],
                $attachments->get(['id', 'disk', 'path'])
                    ->map(fn (TaskAttachment $item) => [$item->id, $item->disk, $item->path])
                    ->all()
            );

            return self::SUCCESS;
        }

        $moved = 0;
        $skipped = 0;

        $attachments->chunkById(100, function ($items) use (&$moved, &$skipped): void {
            foreach ($items as $attachment) {
                try {
                    $source = Storage::disk($attachment->disk);
                    $target = Storage::disk('private');

                    if (! $source->exists($attachment->path)) {
                        $this->warn("Attachment {$attachment->id}: source file is missing; record was not changed.");
                        $skipped++;
                        continue;
                    }

                    $extension = pathinfo($attachment->original_name ?: $attachment->path, PATHINFO_EXTENSION);
                    $newPath = 'attachments/legacy/'.Str::random(48).($extension ? '.'.strtolower($extension) : '');
                    $stream = $source->readStream($attachment->path);

                    if (! is_resource($stream)) {
                        $this->warn("Attachment {$attachment->id}: source stream could not be opened.");
                        $skipped++;
                        continue;
                    }

                    try {
                        $written = $target->writeStream($newPath, $stream);
                    } finally {
                        if (is_resource($stream)) {
                            fclose($stream);
                        }
                    }

                    if (! $written) {
                        $this->warn("Attachment {$attachment->id}: private copy failed.");
                        $skipped++;
                        continue;
                    }

                    $oldDisk = $attachment->disk;
                    $oldPath = $attachment->path;
                    $mime = $attachment->mime_type ?: ($source->mimeType($oldPath) ?: 'application/octet-stream');
                    $size = $attachment->size ?? ($source->size($oldPath) ?: null);

                    // Remove the publicly reachable source before changing the
                    // record. If database persistence fails, restore the source.
                    if (! $source->delete($oldPath)) {
                        $target->delete($newPath);
                        $this->warn("Attachment {$attachment->id}: source could not be removed; skipped.");
                        $skipped++;
                        continue;
                    }

                    try {
                        DB::transaction(function () use ($attachment, $newPath, $mime, $size): void {
                            $attachment->update([
                                'path' => $newPath,
                                'disk' => 'private',
                                'original_name' => $attachment->original_name ?: basename($attachment->path),
                                'mime_type' => $mime ?: 'application/octet-stream',
                                'size' => $size,
                                'uploaded_at' => $attachment->uploaded_at ?: $attachment->created_at ?: now(),
                            ]);
                        });
                    } catch (Throwable $exception) {
                        // Restore the legacy path so the record remains usable.
                        $restoreStream = $target->readStream($newPath);
                        $restored = false;
                        if (is_resource($restoreStream)) {
                            try {
                                $restored = $source->writeStream($oldPath, $restoreStream);
                            } finally {
                                if (is_resource($restoreStream)) {
                                    fclose($restoreStream);
                                }
                            }
                        }
                        $target->delete($newPath);
                        if (! $restored) {
                            $this->error("Attachment {$attachment->id}: database update failed and source restoration also failed.");
                        }
                        throw $exception;
                    }

                    $moved++;
                } catch (Throwable $exception) {
                    $this->error("Attachment {$attachment->id}: {$exception->getMessage()}");
                    $skipped++;
                }
            }
        });

        $this->info("Migrated {$moved} attachment(s) to private storage; {$skipped} skipped.");

        return $skipped > 0 ? self::FAILURE : self::SUCCESS;
    }
}
