<?php

namespace App\Http\Requests\Attachments;

use App\Models\Project;
use App\Models\Task;
use App\Models\TaskAttachment;
use App\Models\TaskComment;
use App\Models\TaskSubmission;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\UploadedFile;
use ZipArchive;

class StoreAttachmentRequest extends FormRequest
{
    public function authorize(): bool
    {
        $attachable = $this->route('project')
            ?? $this->route('task')
            ?? $this->route('comment')
            ?? $this->route('submission');

        $user = $this->user();

        if (! $user || ! (
            $attachable instanceof Project
            || $attachable instanceof Task
            || $attachable instanceof TaskComment
            || $attachable instanceof TaskSubmission
        )) {
            return false;
        }

        return $user->can('create', [TaskAttachment::class, $attachable]);
    }

    public function rules(): array
    {
        return [
            'files' => ['required', 'array', 'min:1', 'max:10'],
            'files.*' => [
                'required',
                'file',
                'max:10240',
                function (string $attribute, mixed $value, \Closure $fail): void {
                    if (! $value instanceof UploadedFile || ! $this->hasAllowedType($value)) {
                        $fail('Each file must be a valid PDF, DOCX, XLSX, PNG, JPG or ZIP file.');
                    }
                },
            ],
        ];
    }

    public function messages(): array
    {
        return [
            'files.required' => 'Choose at least one file to upload.',
            'files.max' => 'You may upload up to 10 files at a time.',
            'files.*.max' => 'Each file must not exceed 10 MB.',
        ];
    }

    /**
     * Validate both the claimed extension and the file's actual contents.
     * Fileinfo MIME detection can vary between operating systems, so a
     * recognizable binary signature or container structure is also checked.
     */
    private function hasAllowedType(UploadedFile $file): bool
    {
        $extension = strtolower($file->getClientOriginalExtension());
        $mime = strtolower((string) $file->getMimeType());
        $path = $file->getRealPath();

        if (! is_string($path) || ! is_file($path)) {
            return false;
        }

        return match ($extension) {
            'pdf' => $this->isPdf($path, $mime),
            'png' => $this->isImage($path, $mime, IMAGETYPE_PNG, ['image/png'], "\x89PNG\r\n\x1a\n"),
            'jpg', 'jpeg' => $this->isImage($path, $mime, IMAGETYPE_JPEG, ['image/jpeg'], "\xff\xd8\xff"),
            'zip' => $this->isZip($path, $mime),
            'docx' => $this->isOfficeDocument(
                $path,
                $mime,
                'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
                'word/document.xml'
            ),
            'xlsx' => $this->isOfficeDocument(
                $path,
                $mime,
                'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
                'xl/workbook.xml'
            ),
            default => false,
        };
    }

    private function isPdf(string $path, string $mime): bool
    {
        if (! $this->mimeMatches($mime, ['application/pdf'])) {
            return false;
        }

        // The PDF header is required near the beginning of a valid PDF.
        $header = file_get_contents($path, false, null, 0, 1024);

        return is_string($header) && str_contains($header, '%PDF-');
    }

    /** @param array<int, string> $allowedMimes */
    private function isImage(
        string $path,
        string $mime,
        int $imageType,
        array $allowedMimes,
        string $signature
    ): bool {
        if (! $this->mimeMatches($mime, $allowedMimes)
            || ! $this->startsWith($path, $signature)) {
            return false;
        }

        $image = @getimagesize($path);

        return is_array($image) && ($image[2] ?? null) === $imageType;
    }

    private function isZip(string $path, string $mime): bool
    {
        if (! $this->mimeMatches($mime, [
            'application/zip',
            'application/x-zip-compressed',
        ])) {
            return false;
        }

        return $this->inspectZip($path, static fn (ZipArchive $archive): bool => true);
    }

    private function isOfficeDocument(
        string $path,
        string $mime,
        string $officeMime,
        string $requiredEntry
    ): bool {
        if (! $this->mimeMatches($mime, [
            $officeMime,
            'application/zip',
            'application/x-zip-compressed',
        ])) {
            return false;
        }

        return $this->inspectZip($path, static function (ZipArchive $archive) use ($requiredEntry): bool {
            return $archive->locateName('[Content_Types].xml') !== false
                && $archive->locateName($requiredEntry) !== false;
        });
    }

    /** @param array<int, string> $allowedMimes */
    private function mimeMatches(string $mime, array $allowedMimes): bool
    {
        // Some Windows/fileinfo configurations return a generic MIME type.
        // In that case the content signature/structure checks above still apply.
        return in_array($mime, $allowedMimes, true)
            || $mime === 'application/octet-stream';
    }

    private function startsWith(string $path, string $signature): bool
    {
        $handle = fopen($path, 'rb');

        if ($handle === false) {
            return false;
        }

        try {
            $contents = fread($handle, strlen($signature));

            return is_string($contents) && hash_equals($signature, $contents);
        } finally {
            fclose($handle);
        }
    }

    /**
     * Open a ZIP-based file and inspect its contents before closing it.
     *
     * @param callable(ZipArchive): bool $inspector
     */
    private function inspectZip(string $path, callable $inspector): bool
    {
        if (! class_exists(ZipArchive::class)) {
            return false;
        }

        $archive = new ZipArchive();
        $opened = $archive->open($path);

        if ($opened !== true) {
            return false;
        }

        try {
            return $inspector($archive);
        } finally {
            $archive->close();
        }
    }
}
