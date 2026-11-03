@props([
    'action',
    'label' => 'Upload files',
    'compact' => false,
])

@php($inputId = 'attachment-files-'.\Illuminate\Support\Str::uuid())

<form method="POST" action="{{ $action }}" enctype="multipart/form-data" {{ $attributes->class(['mt-4 rounded-lg border border-dashed border-gray-300 p-4']) }}>
    @csrf
    <label for="{{ $inputId }}" class="block text-sm font-semibold text-gray-800">{{ $label }}</label>
    <p id="{{ $inputId }}-help" class="mt-1 text-xs text-gray-500">PDF, DOCX, XLSX, PNG, JPG or ZIP · Maximum 10 MB per file · Up to 10 files at a time</p>
    <div class="mt-3 flex flex-col gap-3 sm:flex-row sm:items-center">
        <input
            id="{{ $inputId }}"
            aria-describedby="{{ $inputId }}-help"
            type="file"
            name="files[]"
            multiple
            required
            accept=".pdf,.docx,.xlsx,.png,.jpg,.jpeg,.zip"
            class="block w-full text-sm text-gray-700 file:mr-3 file:rounded-md file:border-0 file:bg-gray-100 file:px-3 file:py-2 file:text-sm file:font-semibold file:text-gray-700 hover:file:bg-gray-200"
        >
        <button type="submit" class="shrink-0 rounded-md bg-indigo-600 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-700">Upload</button>
    </div>
    @error('files') <p role="alert" class="mt-2 text-sm text-red-600">{{ $message }}</p> @enderror
    @foreach ($errors->get('files.*') as $messages)
        @foreach ($messages as $message)
            <p role="alert" class="mt-2 text-sm text-red-600">{{ $message }}</p>
        @endforeach
    @endforeach
</form>
