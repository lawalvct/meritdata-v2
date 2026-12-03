<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}">
<head>
    <meta charset="utf-8">
    <title>Staff login details</title>
    <style>
        @page { margin: 16mm; }
        body { margin: 0; font: 11pt "DejaVu Sans", sans-serif; color: #1e293b; }
        .slip { border: 1pt solid #cbd5e1; padding: 18pt; }
        .school { margin: 0; color: #2e3192; font-weight: bold; }
        h1 { margin: 4pt 0 14pt; font-size: 17pt; }
        table { width: 100%; border-collapse: collapse; }
        th, td { padding: 7pt 8pt; border: 0.5pt solid #cbd5e1; text-align: left; }
        th { width: 145pt; background: #eef0fb; }
        td { overflow-wrap: anywhere; }
        a { color: #2e3192; }
        .credential { font-family: "DejaVu Sans Mono", monospace; font-weight: bold; }
        .note { margin: 12pt 0 0; color: #475569; font-size: 10pt; }
    </style>
</head>
<body>
    <main class="slip">
        <p class="school">{{ $schoolName }}</p>
        <h1>Staff login details</h1>
        <table>
            <tr><th scope="row">Staff member</th><td>{{ $user->name }}</td></tr>
            <tr><th scope="row">Sign-in page</th><td><a href="{{ $loginUrl }}">{{ $loginUrl }}</a></td></tr>
            <tr><th scope="row">Username</th><td class="credential">{{ $user->username }}</td></tr>
            <tr><th scope="row">Temporary password</th><td class="credential">{{ $password }}</td></tr>
        </table>
        <p class="note">Keep this slip private. Change your temporary password when you first sign in.</p>
    </main>
</body>
</html>
