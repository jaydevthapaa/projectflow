# ProjectFlow Phase 6 – File MIME validation correction

## Apply

Copy the `app/Http/Requests/Attachments/StoreAttachmentRequest.php` file into the same path in the existing Laravel project, replacing the current file.

No database migration is required.

## Why

The previous validator relied too heavily on `UploadedFile::getMimeType()`. Fileinfo databases can return different or generic MIME values across Windows and other environments. The updated validator checks the extension together with the actual file signature; it also validates image decodability and ZIP/OOXML container contents.

A file named `fake.pdf` with PNG bytes is rejected because it does not have the PDF signature, regardless of the MIME value returned by the local fileinfo installation.

## Verify

```powershell
php artisan test --filter=AttachmentUploadTest
php artisan test
```
