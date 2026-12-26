<!DOCTYPE html>
<html lang="en">
<head><meta charset="utf-8"><title>Result sheet</title>@include('reports.style')</head>
<body>
    <div class="footer">Unofficial result sheet, generated {{ now()->format('Y-m-d H:i') }} · Page <span class="page"></span></div>
    <h1>Result sheet (unofficial)</h1>
    <p>{{ $student->user->name }} · {{ $student->student_number }}</p>
    <p>{{ $student->activeEnrolment?->programme->name }}</p>
    <p>CGPA: {{ $transcript['cgpa'] ?? '–' }} · Credits attempted: {{ $transcript['credits'] }}</p>
    @forelse ($transcript['semesters'] as $semester)
        <h2>{{ $semester['name'] }} · GPA {{ $semester['gpa'] ?? '–' }}</h2>
        <table>
            <thead><tr><th>Code</th><th>Subject</th><th>Credits</th><th>Mark</th><th>Grade</th><th>Points</th></tr></thead>
            <tbody>
                @foreach ($semester['results'] as $result)
                    <tr><td>{{ $result['code'] }}</td><td>{{ $result['subject'] }}</td><td>{{ $result['credits'] }}</td><td>{{ $result['percent'] }}%</td><td>{{ $result['grade'] }}</td><td>{{ $result['grade_point'] }}</td></tr>
                @endforeach
            </tbody>
        </table>
    @empty
        <p>No results have been published yet.</p>
    @endforelse
</body>
</html>
