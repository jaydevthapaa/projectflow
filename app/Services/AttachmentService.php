<?php

namespace App\Services;

use App\Models\TaskAttachment;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;
use Throwable;

class AttachmentService
{
    /** @param array<int, \Illuminate\Http\UploadedFile> $files */
    public function upload(Model $attachable, array $files, User $uploader): Collection
    {
        $storedPaths = [];

        try {
            return DB::transaction(function () use ($attachable, $files, $uploader, &$storedPaths): Collection {
                $created = [];
                $directory = $this->directoryFor($attachable);

                foreach ($files as $file) {
                    $extension = strtolower($file->getClientOriginalExtension());
                    $filename = Str::random(48).'.'.$extension;
                    $path = Storage::disk('private')->putFileAs(
                        $directory,
                        $file,
                        $filename
                    );

                    if (! is_string($path) || $path === '') {
                        throw new RuntimeException('The uploaded file could not be stored.');
                    }

                    $storedPaths[] = $path;
                    $originalName = $this->safeOriginalName($file->getClientOriginalName());

                    $created[] = $attachable->attachments()->create([
                        'uploaded_by' => $uploader->getKey(),
                        'path' => $path,
                        'disk' => 'private',
                        'original_name' => $originalName,
                        'mime_type' => $file->getMimeType() ?: 'application/octet-stream',
                        'size' => (int) $file->getSize(),
                        'uploaded_at' => now(),
                    ]);
                }

                return collect($created);
            });
        } catch (Throwable $exception) {
            foreach ($storedPaths as $path) {
                Storage::disk('private')->delete($path);
            }

            throw $exception;
        }
    }

    public function delete(TaskAttachment $attachment): void
    {
        $disk = Storage::disk($attachment->disk);
        $originalPath = $attachment->path;
        $stagedPath = 'attachment-trash/'.Str::uuid().'-'.basename($originalPath);
        $staged = false;

        if ($disk->exists($originalPath)) {
            $disk->makeDirectory('attachment-trash');

            if (! $disk->move($originalPath, $stagedPath)) {
                throw new RuntimeException('The file could not be staged for deletion.');
            }

            $staged = true;
        }

        try {
            DB::transaction(fn () => $attachment->delete());
        } catch (Throwable $exception) {
            if ($staged) {
                $disk->move($stagedPath, $originalPath);
            }

            throw $exception;
        }

        if ($staged && ! $disk->delete($stagedPath)) {
            // The metadata is removed and the staged file is no longer reachable
            // through the application. Log it for operational cleanup.
            Log::warning('Unable to remove staged attachment file.', [
                'attachment_id' => $attachment->getKey(),
                'staged_path' => $stagedPath,
                'disk' => $attachment->disk,
            ]);
        }
    }

    private function directoryFor(Model $attachable): string
    {
        $segment = match (class_basename($attachable)) {
            'Project' => 'projects',
            'Task' => 'tasks',
            'TaskComment' => 'comments',
            'TaskSubmission' => 'submissions',
            default => throw new RuntimeException('Unsupported attachment parent type.'),
        };

        return "attachments/{$segment}/{$attachable->getKey()}";
    }

    private function safeOriginalName(string $name): string
    {
        $name = basename(str_replace('\\', '/', $name));
        $name = preg_replace('/[\\x00-\\x1F\\x7F]/u', '', $name) ?: 'attachment';

        return mb_substr($name, 0, 255);
    }
}
