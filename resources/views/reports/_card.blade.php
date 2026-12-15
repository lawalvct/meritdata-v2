{{-- One report card. Everything comes from $card (App\Services\ReportCardData); nothing is hard-coded. --}}
@php
    $n = fn ($value) => $value === null ? '' : rtrim(rtrim(number_format((float) $value, 1, '.', ''), '0'), '.');
    $s = $card['summary'];
    $student = $card['student'];
    $cols = 1 + count($card['components']) + 1 + ($card['third'] ? 3 : 0) + 3 + 2; // 3 again when the Pos. column comes back
@endphp
<div class="rc">
    <table class="head">
        <tr>
            <td style="width: 70px;">@if ($card['logo']) <img src="{{ $card['logo'] }}" alt="" style="width: 62px; height: 62px;"> @endif</td>
            <td class="school">
                <h1>{{ strtoupper($card['section']->report_school_name) }}</h1>
                @if ($card['school']['motto']) <p><em>Motto: {{ $card['school']['motto'] }}</em></p> @endif
                <p>{{ $card['school']['address'] }}</p>
                <p>@if ($card['school']['email']) Email: {{ $card['school']['email'] }} @endif @if (! empty($card['school']['phones'])) · Tel: {{ implode(', ', $card['school']['phones']) }} @endif</p>
            </td>
            <td style="width: 70px; text-align: right;">@if ($card['photo']) <img src="{{ $card['photo'] }}" alt="" style="width: 62px; height: 70px;"> @endif</td>
        </tr>
    </table>

    <div class="title">{{ strtoupper($card['term']->name) }} REPORT · {{ $card['session']->name }}</div>

    <table class="info">
        <tr>
            <td class="k">Name</td><td colspan="3"><strong>{{ $student->full_name }}</strong></td>
            <td class="k">Admission no.</td><td>{{ $student->admission_no }}</td>
        </tr>
        <tr>
            <td class="k">Class</td><td>{{ $card['class']->name }}</td>
            <td class="k">Gender</td><td>{{ ucfirst($student->gender) }}</td>
            <td class="k">Age</td><td>{{ $card['age'] ?? '—' }}</td>
        </tr>
        <tr>
            <td class="k">Days opened</td><td>{{ $card['term']->days_opened ?? '—' }}</td>
            <td class="k">Days present</td><td>{{ $s['present'] ?? '—' }}</td>
            <td class="k">Next term begins</td><td>{{ $card['term']->next_term_begins_on?->format('j M Y') ?? '—' }}</td>
        </tr>
    </table>

    <table class="marks">
        <thead>
            <tr>
                <th style="text-align: left; width: 22%;">Subject</th>
                @foreach ($card['components'] as $component)
                    <th>{{ $component['label'] }}<br>({{ $n($component['weight']) }}%)</th>
                @endforeach
                <th>Total<br>(100)</th>
                @if ($card['third']) <th>1st<br>Term</th><th>2nd<br>Term</th><th>Cumu-<br>lative</th> @endif
                <th>Class<br>Avg</th><th>Highest</th><th>Lowest</th>{{-- <th>Pos.</th> (hidden for now) --}}<th>Grade</th><th>Remark</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($card['rows'] as $row)
                <tr @class(['alt' => $loop->even])>
                    <td class="l">{{ $row['subject'] }}</td>
                    @foreach ($row['cells'] as $cell)
                        <td>@if ($cell['absent']) <span class="abs">ABS</span> @else {{ $n($cell['value']) }} @endif</td>
                    @endforeach
                    <td><strong>{{ $n($row['total']) }}</strong></td>
                    @if ($card['third'])
                        <td>{{ $n($row['first']) }}</td><td>{{ $n($row['second']) }}</td><td><strong>{{ $n($row['cumulative']) }}</strong></td>
                    @endif
                    <td>{{ $n($row['average']) }}</td><td>{{ $n($row['highest']) }}</td><td>{{ $n($row['lowest']) }}</td>
                    {{-- <td>{{ $row['position'] ?? '' }}</td> (Pos. hidden for now) --}}<td><strong>{{ $row['grade'] }}</strong></td><td>{{ $row['remark'] }}</td>
                </tr>
            @empty
                <tr><td colspan="{{ $cols }}" style="padding: 12px;">No scores have been entered yet.</td></tr>
            @endforelse
        </tbody>
    </table>

    @if ($s['provisional'])
        <div class="note">Provisional: some scores are still being entered, so these figures may change.</div>
    @endif

    <table class="sum">
        <tr>
            <td class="k">Total score</td><td>{{ $n($s['total']) }}</td>
            <td class="k">Subjects</td><td>{{ $s['counted'] }}</td>
            <td class="k">Average</td><td><strong>{{ number_format($s['average'], 1) }}%</strong></td>
        </tr>
        {{-- Position is hidden for now. To bring it back, put these two cells first in a second row for every term.
            <td class="k">Position</td>
            <td>@if ($card['showPosition'] && $s['position']) {{ $s['position'] }} of {{ $s['classSize'] }} @else — @endif</td>
        --}}
        @if ($card['third'])
            <tr>
                <td class="k">Cumulative avg.</td><td><strong>{{ $s['cumulative'] !== null ? number_format($s['cumulative'], 1).'%' : '—' }}</strong></td>
                <td class="k">Status</td><td><strong>{{ $card['status'] ?? '—' }}</strong></td>
                <td class="k"></td><td></td>
            </tr>
        @endif
    </table>

    <table class="key">
        <tr>
            <th>Grading key</th>
            @foreach ($card['gradeKey'] as $band) <td><strong>{{ $band->grade }}</strong> {{ $n($band->min_score) }}–{{ $n($band->max_score) }} {{ $band->remark }}</td> @endforeach
        </tr>
    </table>

    <table class="remarks">
        <tr>
            <td style="width: 50%;">
                <div class="k">Class teacher's remark</div>
                <div style="min-height: 26px;">{{ $card['teacherRemark'] }}</div>
                <div class="sigline">@if ($card['teacherSignature']) <img src="{{ $card['teacherSignature'] }}" alt=""> @endif</div>
                <div class="k">{{ $card['teacherName'] ?? 'Class teacher' }}</div>
            </td>
            <td style="width: 50%;">
                <div class="k">{{ $card['section']->head_title }}'s remark</div>
                <div style="min-height: 26px;">{{ $card['headRemark'] }}</div>
                <table><tr>
                    <td style="border: 0; padding: 0;"><div class="sigline">@if ($card['headSignature']) <img src="{{ $card['headSignature'] }}" alt=""> @endif</div></td>
                    <td class="stamp" style="border: 0; padding: 0;">@if ($card['stamp']) <img src="{{ $card['stamp'] }}" alt=""> @endif</td>
                </tr></table>
                <div class="k">{{ $card['section']->head_name ?: $card['section']->head_title }}</div>
            </td>
        </tr>
    </table>
</div>
