<!DOCTYPE html>
<html lang="en">
<head><meta charset="utf-8"><title>{{ $title }}</title>@include('reports.style')</head>
<body>
    <div class="footer">Student Management System · {{ $title }} · Page <span class="page"></span></div>
    <h1>{{ $title }}</h1>
    <p>Generated {{ now()->format('Y-m-d H:i') }} by {{ $user->name }} · {{ $rows->count() }} rows</p>
    <p>Filters: {{ $filters ? collect($filters)->map(fn ($value, $label) => "$label: $value")->implode(', ') : 'none' }}</p>
    <table>
        <thead><tr>@foreach ($columns as $column)<th>{{ $column }}</th>@endforeach</tr></thead>
        <tbody>
            @forelse ($rows as $row)
                <tr>@foreach ($row as $value)<td>{{ $value }}</td>@endforeach</tr>
            @empty
                <tr><td colspan="{{ count($columns) }}">No records match these filters.</td></tr>
            @endforelse
        </tbody>
    </table>
</body>
</html>
