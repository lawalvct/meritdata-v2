<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Login slips · {{ $class->name }}</title>
    <style>
        @page { margin: 14mm 12mm; }
        body { font-family: DejaVu Sans, sans-serif; font-size: 10px; color: #1e293b; }
        h1 { font-size: 14px; margin: 0 0 2px; color: #2e3192; }
        .sub { color: #64748b; margin-bottom: 10px; }
        table.grid { width: 100%; border-collapse: separate; border-spacing: 6px; }
        td.slip { width: 50%; border: 1px dashed #94a3b8; padding: 8px 10px; vertical-align: top; }
        .school { font-weight: bold; color: #2e3192; font-size: 10px; }
        .name { font-size: 12px; font-weight: bold; margin: 4px 0 6px; }
        .row { margin: 2px 0; }
        .label { color: #64748b; display: inline-block; width: 62px; }
        .code { font-family: DejaVu Sans Mono, monospace; font-weight: bold; font-size: 12px; letter-spacing: 1px; }
        .set { color: #64748b; font-style: italic; }
        .parent { margin-top: 6px; padding-top: 5px; border-top: 1px solid #e2e8f0; }
        .note { margin-top: 6px; color: #64748b; font-size: 8px; }
    </style>
</head>
<body>
    <h1>{{ $school['name'] }}: login slips</h1>
    <div class="sub">{{ $class->name }} · {{ $session?->name }} · sign in at {{ $loginUrl }}</div>

    <table class="grid">
        @foreach (collect($slips)->chunk(2) as $pair)
            <tr>
                @foreach ($pair as $slip)
                    <td class="slip">
                        <div class="school">{{ $school['short_name'] }} · {{ $class->name }}</div>
                        <div class="name">{{ $slip['name'] }}</div>
                        <div class="row"><span class="label">Username</span> <span class="code">{{ $slip['admission_no'] }}</span></div>
                        <div class="row"><span class="label">Password</span>
                            @if ($slip['password'])
                                <span class="code">{{ $slip['password'] }}</span>
                            @else
                                <span class="set">already chosen by student</span>
                            @endif
                        </div>
                        @if ($slip['parent'])
                            <div class="parent">
                                <div class="row"><span class="label">Parent</span> <span class="code">{{ $slip['parent']['username'] }}</span></div>
                                <div class="row"><span class="label">Password</span>
                                    @if ($slip['parent']['password'])
                                        <span class="code">{{ $slip['parent']['password'] }}</span>
                                    @else
                                        <span class="set">already chosen by parent</span>
                                    @endif
                                </div>
                            </div>
                        @endif
                        <div class="note">Change the password when you first sign in.</div>
                    </td>
                @endforeach
                @if ($pair->count() === 1)
                    <td class="slip" style="border: none;"></td>
                @endif
            </tr>
        @endforeach
    </table>
</body>
</html>
