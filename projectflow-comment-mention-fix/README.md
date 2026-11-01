# ProjectFlow comment mention validation fix

Merge these files into the Laravel project root, preserving the directory structure.

Changes:
- Replace Eloquent-only `modelKeys()` with collection-safe `pluck('id')->all()` when logging mentioned users.
- Keep comments without mentions valid and log an empty mention ID array.
- Validate email-shaped tokens used as mentions: exactly one leading `@` is required, e.g. `@employee@example.com`.
- Show validation errors as an accessible alert in the task comments form.
- Tighten mention parsing so a doubled `@@` is not parsed as a valid mention.
- Add regression tests for unmentioned comments, missing `@`, and doubled `@@`.

After merging, run:

```powershell
php artisan test --filter=TaskCommentMentionTest
php artisan test
```

No migration is required.
