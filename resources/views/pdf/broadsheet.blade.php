<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}">
<head>
    <meta charset="utf-8">
    <title>{{ $class->name }} Broadsheet</title>
    <style>
        @page { margin: 8mm; }
        body { margin: 0; font: 8pt "DejaVu Sans", sans-serif; color: #1e293b; }
        h1 { margin: 2pt 0 4pt; font-size: 16pt; }
        p { margin: 0 0 5pt; }
        .school { font-weight: bold; color: #365579; }
        .note { color: #475569; }
        .next-subjects { page-break-before: always; }
        table { width: 100%; table-layout: fixed; border-collapse: collapse; }
        th, td { border: 0.5pt solid #c3cfdf; padding: 3pt; text-align: center; }
        th { background: #e2eaf4; }
        td { padding: 2pt 3pt; }
        tbody tr:nth-child(even) { background: #f1f5f9; }
        .position { width: 4%; }
        .student { width: 18%; text-align: left; overflow-wrap: anywhere; }
        .summary { width: 5%; }
        .subject { padding: 0; }
        .subject-heading { position: relative; }
        .subject-heading span {
            position: absolute;
            display: block;
            left: 50%;
            bottom: 6pt;
            text-align: left;
            line-height: 1.05;
            overflow-wrap: anywhere;
            transform-origin: left center;
            transform: translateY(50%) rotate(-90deg);
        }
        .provisional { color: #475569; font-size: 7pt; }
    </style>
</head>
<body>
    @php($subjectGroups = $subjects->chunk(20)->whenEmpty(fn ($groups) => $groups->push(collect())))
    @foreach ($subjectGroups as $group)
        @php($subjectHeadingLength = max(112, min(320, ceil(3.2 * $group->max(fn ($cs) => mb_strwidth($cs->subject->name))))))
        <div @class(['next-subjects' => ! $loop->first])>
            <div class="school">{{ config('school.short_name') }}</div>
            <h1>{{ $class->name }} Broadsheet</h1>
            <p>{{ $term->label }}@if ($subjectGroups->count() > 1) · Subject group {{ $loop->iteration }} of {{ $subjectGroups->count() }}@endif</p>
            @if ($rows->isEmpty())
                <p>Results appear once scores are saved.</p>
            @else
                <p class="note">Subject totals out of 100. A dash indicates a missing score.</p>
                <table>
                    <thead>
                        <tr>
                            <th scope="col" class="position">Pos</th>
                            <th scope="col" class="student">Student</th>
                            @foreach ($group as $cs)
                                <th scope="col" class="subject">
                                    <div class="subject-heading" style="height: {{ $subjectHeadingLength + 12 }}pt">
                                        <span style="width: {{ $subjectHeadingLength }}pt">{{ $cs->subject->name }}</span>
                                    </div>
                                </th>
                            @endforeach
                            <th scope="col" class="summary">Total</th>
                            <th scope="col" class="summary">Avg</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($rows as $row)
                            <tr>
                                <td>{{ $row['result']->position ?? '—' }}</td>
                                <td class="student">
                                    {{ $row['result']->student->full_name }}
                                    @if ($row['result']->is_provisional) <div class="provisional">Provisional</div> @endif
                                </td>
                                @foreach ($group as $cs)
                                    <td>{{ $row['scores'][$cs->subject_id] ?? '—' }}</td>
                                @endforeach
                                <td>{{ rtrim(rtrim(number_format($row['result']->total, 1, '.', ''), '0'), '.') }}</td>
                                <td>{{ number_format($row['result']->average, 1) }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            @endif
        </div>
    @endforeach
</body>
</html>
