\
@props([
    'attachments',
    'emptyMessage' => 'No files uploaded yet.',
])

<div class="divide-y divide-gray-100">
    @forelse ($attachments as $attachment)
        <div class="flex flex-col gap-3 py-3 sm:flex-row sm:items-center sm:justify-between">
            <div class="flex min-w-0 items-start gap-3">
                <div class="rounded-md bg-gray-100 p-2 text-gray-500" aria-hidden="true">
                    <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7"><path stroke-linecap="round" stroke-linejoin="round" d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><path stroke-linecap="round" stroke-linejoin="round" d="M14 2v6h6M8 13h8M8 17h8"/></svg>
                </div>
                <div class="min-w-0">
                    <p class="break-all text-sm font-medium text-gray-900">{{ $attachment->original_name ?: basename($attachment->path) }}</p>
                    <p class="mt-1 text-xs text-gray-500">
                        {{ $attachment->uploader?->name ?? 'Former user' }}
                        · {{ $attachment->uploaded_at?->format('M d, Y g:i A') ?? $attachment->created_at?->format('M d, Y g:i A') }}
                        @if ($attachment->size !== null)
                            · {{ $attachment->size >= 1048576 ? number_format($attachment->size / 1048576, 2).' MB' : number_format($attachment->size / 1024, 1).' KB' }}
                        @endif
                    </p>
                    @if ($attachment->disk !== 'private')
                        <p class="mt-1 text-xs text-amber-700">Legacy file storage. Run <code>php artisan attachments:secure-legacy</code> to move it to private storage.</p>
                    @endif
                </div>
            </div>
            <div class="flex shrink-0 items-center gap-3 sm:justify-end">
                @if ($attachment->disk === 'private')
                    <a href="{{ route('attachments.download', $attachment) }}" class="text-sm font-medium text-indigo-700 hover:text-indigo-900">Download</a>
                @endif
                @can('delete', $attachment)
                    <form method="POST" action="{{ route('attachments.destroy', $attachment) }}" onsubmit="return confirm('Delete this attachment?')">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="text-sm font-medium text-red-600 hover:text-red-800">Delete</button>
                    </form>
                @endcan
            </div>
        </div>
    @empty
        <p class="py-6 text-center text-sm text-gray-500">{{ $emptyMessage }}</p>
    @endforelse
</div>
