<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>{{ $title }}</title>
    <style>
        body { font-family: DejaVu Sans, sans-serif; color: #1f2937; font-size: 9px; }
        h1 { font-size: 18px; margin-bottom: 4px; }
        .meta { color: #6b7280; margin-bottom: 14px; font-size: 8px; }
        table { width: 100%; border-collapse: collapse; }
        th { background: #eef2ff; color: #3730a3; text-align: left; }
        th, td { border: 1px solid #d1d5db; padding: 6px 5px; }
        tr:nth-child(even) { background: #f9fafb; }
    </style>
</head>
<body>
    <h1>{{ $title }}</h1>
    <div class="meta">
        Generated {{ $generatedAt->format('Y-m-d H:i') }}
        @if (($filters['date_from'] ?? null) || ($filters['date_to'] ?? null))
            · Task created: {{ $filters['date_from'] ?? 'Any' }} to {{ $filters['date_to'] ?? 'Any' }}
        @endif
    </div>
    <table>
        <thead><tr>@foreach ($headings as $heading)<th>{{ $heading }}</th>@endforeach</tr></thead>
        <tbody>
            @foreach ($rows as $row)
                <tr>@foreach ($row as $cell)<td>{{ $cell ?? '—' }}</td>@endforeach</tr>
            @endforeach
        </tbody>
    </table>
</body>
</html>
