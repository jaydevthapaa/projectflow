\
# ProjectFlow Phase 6 – Private File Management

## Design decision: reuse the existing polymorphic `task_attachments` table

The Phase 2 schema already created `task_attachments` with Laravel's `morphs('attachable')`, and the Project, Task, TaskComment and TaskSubmission models already expose `attachments()` MorphMany relationships. This is already the desired polymorphic attachment architecture. Phase 6 extends that table instead of creating a duplicate `attachments` table.

The migration adds `original_name`, `mime_type`, `size` and `uploaded_at`, and changes the default disk to `private`. Existing rows remain valid because the new metadata columns are nullable for legacy compatibility. All new uploads populate all metadata fields and are stored on the private local disk.

## Supported uploads

- PDF, DOCX, XLSX, PNG, JPG/JPEG and ZIP.
- Maximum 10 MB per file.
- Up to 10 files per upload request.
- Server-detected MIME checks are paired with extension checks. DOCX/XLSX ZIP containers are checked for their expected internal Office document entries.
- Random 48-character storage filenames; original filenames are metadata only.

## Authorization

- Downloads are served only through `attachments.download`, never by exposing a storage URL.
- A user must be authorized to view the parent Project or Task. Comment and Submission attachments inherit authorization from their parent Task.
- Employees can upload to projects they belong to and tasks assigned to them. Managers can upload within projects they manage. Super Admins can upload anywhere. Comment uploads are limited to the comment author or the owning Manager/Admin; submission uploads are limited to the submitter or owning Manager/Admin.
- Deletion is allowed to the uploader, the owning Manager, or a Super Admin. Manager/Admin deletion is additionally checked against the `delete attachments` permission.

## Existing public-disk files

Before Phase 6, the demo seeder and any earlier development uploads may have saved files on the `public` disk. The migration does not move filesystem objects, because file operations inside SQL migrations cannot be reliably rolled back.

After deploying and migrating, inspect the legacy records:

```powershell
php artisan attachments:secure-legacy --dry-run
```

Then migrate them:

```powershell
php artisan attachments:secure-legacy
```

The command copies each existing file to private storage, removes the source copy, and updates the metadata. Missing source files are reported and left unchanged. The download controller deliberately refuses legacy non-private disk records until they are migrated.

## Installation

```powershell
composer dump-autoload
php artisan optimize:clear
php artisan migrate
php artisan attachments:secure-legacy --dry-run
php artisan attachments:secure-legacy
php artisan test
npm run build
```

Do not run `migrate:fresh` on the existing development database.

## Files/components/routes

- `AttachmentService` provides filesystem/database compensation on upload and staged deletion.
- `StoreAttachmentRequest` validates type, MIME and size.
- `AttachmentPolicy` authorizes uploads, downloads and deletions.
- `AttachmentController` stores under Project, Task, Comment and Submission parents, and serves private downloads.
- `<x-attachments.upload-form>` and `<x-attachments.file-list>` are reusable anonymous Blade components.
- Routes use nested upload endpoints and a shared authenticated download/delete endpoint.

## Testing added

- Upload metadata and private disk storage.
- Uploads for all four polymorphic attachable types.
- Invalid extension, oversize and extension/content mismatch rejection.
- Viewer upload denial.
- Unauthorized download denial and project-member download success.
- Uploader, owning Manager and Super Admin deletion.
